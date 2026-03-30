<?php
/**
 * Plugin Name: MOH Top Announcement Bar
 * Plugin URI:  https://masterofhoundsacademy.com
 * Description: Adds a customizable announcement bar above the Divi header. Manage text, button, colors and font sizes from Settings > Top Bar.
 * Version:     1.1.0
 * Author:      ClientClicks
 * Author URI:  https://clientclicks.com
 * License:     GPL2
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'MOH_TOP_BAR_VERSION', '1.1.0' );

/* ──────────────────────────────────────────────
   1. ADMIN SETTINGS PAGE
─────────────────────────────────────────────── */

add_action( 'admin_menu', 'moh_top_bar_add_menu' );
function moh_top_bar_add_menu() {
    add_options_page(
        'Top Announcement Bar',
        'Top Bar',
        'manage_options',
        'moh-top-bar',
        'moh_top_bar_settings_page'
    );
}

add_action( 'admin_init', 'moh_top_bar_register_settings' );
function moh_top_bar_register_settings() {
    register_setting( 'moh_top_bar_group', 'moh_top_bar_options', 'moh_top_bar_sanitize' );
}

function moh_top_bar_sanitize( $input ) {
    $clean = [];
    $clean['enabled']        = isset( $input['enabled'] ) ? 1 : 0;
    $clean['message']        = sanitize_text_field( $input['message'] ?? '' );
    $clean['btn_text']       = sanitize_text_field( $input['btn_text'] ?? '' );
    $clean['btn_url']        = esc_url_raw( $input['btn_url'] ?? '' );
    $clean['btn_new_tab']    = isset( $input['btn_new_tab'] ) ? 1 : 0;
    $clean['bg_color']       = moh_sanitize_color( $input['bg_color'] ?? '#1a2e4a' );
    $clean['text_color']     = moh_sanitize_color( $input['text_color'] ?? '#ffffff' );
    $clean['btn_color']      = moh_sanitize_color( $input['btn_color'] ?? '#ffffff' );
    $clean['btn_text_color'] = moh_sanitize_color( $input['btn_text_color'] ?? '#1a2e4a' );
    $clean['msg_font_size']  = intval( $input['msg_font_size'] ?? 15 );
    $clean['btn_font_size']  = intval( $input['btn_font_size'] ?? 14 );

    // Clamp font sizes to sensible range
    $clean['msg_font_size'] = max( 10, min( 40, $clean['msg_font_size'] ) );
    $clean['btn_font_size'] = max( 10, min( 40, $clean['btn_font_size'] ) );

    return $clean;
}

/**
 * Accept both #rrggbb and #rgb hex values (color picker always sends #rrggbb,
 * but the text hex field may send either).
 */
function moh_sanitize_color( $color ) {
    $color = trim( $color );
    // Ensure leading #
    if ( $color && $color[0] !== '#' ) {
        $color = '#' . $color;
    }
    // sanitize_hex_color accepts #rrggbb and #rgb
    $result = sanitize_hex_color( $color );
    return $result ?: '#000000';
}

function moh_top_bar_defaults() {
    return [
        'enabled'        => 1,
        'message'        => 'New Classes Open for Enrollment',
        'btn_text'       => 'Book Class',
        'btn_url'        => '',
        'btn_new_tab'    => 0,
        'bg_color'       => '#1a2e4a',
        'text_color'     => '#ffffff',
        'btn_color'      => '#ffffff',
        'btn_text_color' => '#1a2e4a',
        'msg_font_size'  => 15,
        'btn_font_size'  => 14,
    ];
}

/* ──────────────────────────────────────────────
   Helper: compute hover color (server-side, used
   for the <style> block in wp_head)
─────────────────────────────────────────────── */

/**
 * Given a hex color, return a lightened or darkened version.
 * If the color is "dark" (luminance < 0.5) → lighten by $amount.
 * If the color is "light"                  → darken  by $amount.
 * $amount is 0–255.
 */
function moh_auto_hover_color( $hex, $amount = 40 ) {
    $hex = ltrim( $hex, '#' );
    if ( strlen( $hex ) === 3 ) {
        $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    }
    $r = hexdec( substr( $hex, 0, 2 ) );
    $g = hexdec( substr( $hex, 2, 2 ) );
    $b = hexdec( substr( $hex, 4, 2 ) );

    // Perceived luminance (0–1)
    $luminance = ( 0.299 * $r + 0.587 * $g + 0.114 * $b ) / 255;

    if ( $luminance < 0.5 ) {
        // Dark → lighten
        $r = min( 255, $r + $amount );
        $g = min( 255, $g + $amount );
        $b = min( 255, $b + $amount );
    } else {
        // Light → darken
        $r = max( 0, $r - $amount );
        $g = max( 0, $g - $amount );
        $b = max( 0, $b - $amount );
    }

    return sprintf( '#%02x%02x%02x', $r, $g, $b );
}

/* ──────────────────────────────────────────────
   Admin page HTML
─────────────────────────────────────────────── */

function moh_top_bar_settings_page() {
    $opts = get_option( 'moh_top_bar_options', moh_top_bar_defaults() );

    // Pre-compute hover color for the preview
    $hover_color = moh_auto_hover_color( $opts['btn_color'] );
    ?>
    <div class="wrap" id="moh-admin-wrap">
        <h1>📢 Top Announcement Bar</h1>
        <p class="description">Use the fields below to update the announcement bar at the top of every page. Changes take effect immediately after you save.</p>

        <style>
        /* ── color-picker row ── */
        .moh-color-field {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .moh-color-field input[type="color"] {
            width: 44px;
            height: 36px;
            padding: 2px;
            border: 1px solid #ccc;
            border-radius: 4px;
            cursor: pointer;
            background: none;
        }
        .moh-hex-input {
            width: 90px;
            font-family: monospace;
            font-size: 13px;
            padding: 6px 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        .moh-hex-input.moh-hex-error {
            border-color: #c00;
            background: #fff0f0;
        }
        /* ── font-size row ── */
        .moh-font-size-field {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .moh-font-size-field input[type="number"] {
            width: 70px;
        }
        /* ── preview ── */
        #moh-preview-wrap {
            margin: 20px 0;
            border: 1px solid #ddd;
            border-radius: 6px;
            overflow: hidden;
        }
        #moh-preview {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 12px 24px;
            gap: 0;
            flex-wrap: wrap;
            font-family: sans-serif;
        }
        #preview-msg {
            text-align: center;
        }
        #preview-btn {
            margin-left: 20px;
            display: inline-block;
            padding: 7px 20px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: 600;
            white-space: nowrap;
            transition: background 0.2s;
            cursor: pointer;
        }
        </style>

        <form method="post" action="options.php">
            <?php settings_fields( 'moh_top_bar_group' ); ?>

            <table class="form-table" role="presentation">

                <!-- Enable -->
                <tr>
                    <th scope="row">Enable Bar</th>
                    <td>
                        <label>
                            <input type="checkbox" name="moh_top_bar_options[enabled]" value="1"
                                   id="moh_enabled"
                                   <?php checked( $opts['enabled'], 1 ); ?> />
                            Show the announcement bar on the website
                        </label>
                    </td>
                </tr>

                <!-- Message text -->
                <tr>
                    <th scope="row"><label for="moh_message">Announcement Text</label></th>
                    <td>
                        <input type="text" id="moh_message" name="moh_top_bar_options[message]"
                               value="<?php echo esc_attr( $opts['message'] ); ?>"
                               class="large-text"
                               placeholder="e.g. New Classes Open for Enrollment" />
                        <p class="description">This text appears centered in the bar.</p>
                    </td>
                </tr>

                <!-- Message font size -->
                <tr>
                    <th scope="row"><label for="moh_msg_font_size">Message Font Size</label></th>
                    <td>
                        <div class="moh-font-size-field">
                            <input type="number" id="moh_msg_font_size"
                                   name="moh_top_bar_options[msg_font_size]"
                                   value="<?php echo esc_attr( $opts['msg_font_size'] ); ?>"
                                   min="10" max="40" step="1" class="small-text" />
                            <span>px</span>
                        </div>
                    </td>
                </tr>

                <!-- Button text -->
                <tr>
                    <th scope="row"><label for="moh_btn_text">Button Text</label></th>
                    <td>
                        <input type="text" id="moh_btn_text" name="moh_top_bar_options[btn_text]"
                               value="<?php echo esc_attr( $opts['btn_text'] ); ?>"
                               class="regular-text"
                               placeholder="e.g. Book Class" />
                        <p class="description">Leave blank to hide the button.</p>
                    </td>
                </tr>

                <!-- Button font size -->
                <tr>
                    <th scope="row"><label for="moh_btn_font_size">Button Font Size</label></th>
                    <td>
                        <div class="moh-font-size-field">
                            <input type="number" id="moh_btn_font_size"
                                   name="moh_top_bar_options[btn_font_size]"
                                   value="<?php echo esc_attr( $opts['btn_font_size'] ); ?>"
                                   min="10" max="40" step="1" class="small-text" />
                            <span>px</span>
                        </div>
                    </td>
                </tr>

                <!-- Button URL -->
                <tr>
                    <th scope="row"><label for="moh_btn_url">Button Link (URL)</label></th>
                    <td>
                        <input type="url" id="moh_btn_url" name="moh_top_bar_options[btn_url]"
                               value="<?php echo esc_attr( $opts['btn_url'] ); ?>"
                               class="large-text"
                               placeholder="https://yoursite.com/book" />
                    </td>
                </tr>

                <!-- New tab -->
                <tr>
                    <th scope="row">Open Link In</th>
                    <td>
                        <label>
                            <input type="checkbox" name="moh_top_bar_options[btn_new_tab]" value="1"
                                   <?php checked( $opts['btn_new_tab'], 1 ); ?> />
                            Open in a new tab
                        </label>
                    </td>
                </tr>

                <!-- Color rows (macro for DRY) -->
                <?php
                $color_fields = [
                    'bg_color'       => [ 'Bar Background Color', '' ],
                    'text_color'     => [ 'Message Text Color', '' ],
                    'btn_color'      => [ 'Button Background Color', 'Hover color is calculated automatically.' ],
                    'btn_text_color' => [ 'Button Text Color', '' ],
                ];
                foreach ( $color_fields as $key => $meta ) :
                    $val   = esc_attr( $opts[ $key ] );
                    $label = $meta[0];
                    $desc  = $meta[1];
                    $picker_id = 'moh_color_picker_' . $key;
                    $hex_id    = 'moh_hex_' . $key;
                ?>
                <tr>
                    <th scope="row"><label for="<?php echo $hex_id; ?>"><?php echo $label; ?></label></th>
                    <td>
                        <div class="moh-color-field">
                            <input type="color"
                                   id="<?php echo $picker_id; ?>"
                                   data-hex-target="<?php echo $hex_id; ?>"
                                   value="<?php echo $val; ?>" />
                            <input type="text"
                                   id="<?php echo $hex_id; ?>"
                                   name="moh_top_bar_options[<?php echo $key; ?>]"
                                   class="moh-hex-input"
                                   data-picker-target="<?php echo $picker_id; ?>"
                                   data-color-key="<?php echo $key; ?>"
                                   value="<?php echo $val; ?>"
                                   maxlength="7"
                                   placeholder="#1a2e4a" />
                        </div>
                        <?php if ( $desc ) : ?>
                            <p class="description"><?php echo $desc; ?></p>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>

            </table>

            <!-- Live preview -->
            <h2>Preview</h2>
            <div id="moh-preview-wrap">
                <div id="moh-preview" style="
                    background: <?php echo esc_attr( $opts['bg_color'] ); ?>;
                    color: <?php echo esc_attr( $opts['text_color'] ); ?>;
                    font-size: <?php echo intval( $opts['msg_font_size'] ); ?>px;
                ">
                    <span id="preview-msg"><?php echo esc_html( $opts['message'] ?: 'Your announcement text will appear here.' ); ?></span>
                    <a id="preview-btn" href="#" style="
                        background: <?php echo esc_attr( $opts['btn_color'] ); ?>;
                        color: <?php echo esc_attr( $opts['btn_text_color'] ); ?>;
                        font-size: <?php echo intval( $opts['btn_font_size'] ); ?>px;
                        margin-left: 20px;
                    "><?php echo esc_html( $opts['btn_text'] ?: 'Button' ); ?></a>
                </div>
            </div>

            <?php submit_button( 'Save Changes' ); ?>
        </form>
    </div>

    <script>
    (function () {

        /* ── Utility: hex → {r,g,b} ── */
        function hexToRgb(hex) {
            hex = hex.replace(/^#/, '');
            if (hex.length === 3) hex = hex[0]+hex[0]+hex[1]+hex[1]+hex[2]+hex[2];
            if (hex.length !== 6) return null;
            return {
                r: parseInt(hex.slice(0,2),16),
                g: parseInt(hex.slice(2,4),16),
                b: parseInt(hex.slice(4,6),16)
            };
        }

        /* ── Utility: compute auto-hover color ── */
        function autoHoverColor(hex, amount) {
            amount = amount || 40;
            var rgb = hexToRgb(hex);
            if (!rgb) return hex;
            var lum = (0.299*rgb.r + 0.587*rgb.g + 0.114*rgb.b) / 255;
            var r, g, b;
            if (lum < 0.5) {
                // dark → lighten
                r = Math.min(255, rgb.r + amount);
                g = Math.min(255, rgb.g + amount);
                b = Math.min(255, rgb.b + amount);
            } else {
                // light → darken
                r = Math.max(0, rgb.r - amount);
                g = Math.max(0, rgb.g - amount);
                b = Math.max(0, rgb.b - amount);
            }
            return '#' + [r,g,b].map(function(v){
                return ('0'+v.toString(16)).slice(-2);
            }).join('');
        }

        /* ── Utility: is a string a valid hex color? ── */
        function isValidHex(str) {
            return /^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(str);
        }

        /* ── DOM refs ── */
        var preview    = document.getElementById('moh-preview');
        var previewMsg = document.getElementById('preview-msg');
        var previewBtn = document.getElementById('preview-btn');

        /* ── Color state ── */
        var colors = {
            bg_color:       '<?php echo esc_js( $opts['bg_color'] ); ?>',
            text_color:     '<?php echo esc_js( $opts['text_color'] ); ?>',
            btn_color:      '<?php echo esc_js( $opts['btn_color'] ); ?>',
            btn_text_color: '<?php echo esc_js( $opts['btn_text_color'] ); ?>'
        };

        /* ── Sync preview from current state ── */
        function syncPreview() {
            var msg     = document.getElementById('moh_message').value || 'Your announcement text will appear here.';
            var btnText = document.getElementById('moh_btn_text').value || 'Button';
            var msgSize = parseInt(document.getElementById('moh_msg_font_size').value) || 15;
            var btnSize = parseInt(document.getElementById('moh_btn_font_size').value) || 14;

            previewMsg.textContent    = msg;
            previewBtn.textContent    = btnText;
            preview.style.background = colors.bg_color;
            preview.style.color      = colors.text_color;
            preview.style.fontSize   = msgSize + 'px';
            previewBtn.style.background = colors.btn_color;
            previewBtn.style.color      = colors.btn_text_color;
            previewBtn.style.fontSize   = btnSize + 'px';
            previewBtn.dataset.hoverColor = autoHoverColor(colors.btn_color);
        }

        /* ── Wire color pickers ↔ hex text fields ── */
        document.querySelectorAll('input[type="color"][data-hex-target]').forEach(function(picker) {
            var hexId = picker.dataset.hexTarget;
            var hexEl = document.getElementById(hexId);

            // Picker → text field
            picker.addEventListener('input', function() {
                hexEl.value = picker.value;
                hexEl.classList.remove('moh-hex-error');
                colors[hexEl.dataset.colorKey] = picker.value;
                syncPreview();
            });

            // Text field → picker (only when valid)
            hexEl.addEventListener('input', function() {
                var val = hexEl.value.trim();
                if (val && val[0] !== '#') val = '#' + val;
                if (isValidHex(val)) {
                    // Normalize to 6-char
                    if (val.length === 4) {
                        val = '#' + val[1]+val[1]+val[2]+val[2]+val[3]+val[3];
                    }
                    picker.value = val;
                    hexEl.value  = val;
                    hexEl.classList.remove('moh-hex-error');
                    colors[hexEl.dataset.colorKey] = val;
                    syncPreview();
                } else {
                    hexEl.classList.add('moh-hex-error');
                }
            });

            // Also accept paste
            hexEl.addEventListener('paste', function() {
                setTimeout(function(){ hexEl.dispatchEvent(new Event('input')); }, 0);
            });
        });

        /* ── Wire text / size inputs ── */
        ['moh_message', 'moh_btn_text', 'moh_msg_font_size', 'moh_btn_font_size'].forEach(function(id) {
            var el = document.getElementById(id);
            if (el) el.addEventListener('input', syncPreview);
        });

        /* ── Hover simulation on preview button ── */
        previewBtn.addEventListener('mouseenter', function() {
            var hc = this.dataset.hoverColor;
            if (hc) this.style.background = hc;
        });
        previewBtn.addEventListener('mouseleave', function() {
            this.style.background = colors.btn_color;
        });

        /* ── Initial render ── */
        syncPreview();

    })();
    </script>
    <?php
}

/* ──────────────────────────────────────────────
   2. FRONT-END STYLES
─────────────────────────────────────────────── */

add_action( 'wp_head', 'moh_top_bar_styles' );
function moh_top_bar_styles() {
    $opts = get_option( 'moh_top_bar_options', moh_top_bar_defaults() );
    if ( empty( $opts['enabled'] ) ) return;

    $bg          = esc_attr( $opts['bg_color'] );
    $tc          = esc_attr( $opts['text_color'] );
    $bc          = esc_attr( $opts['btn_color'] );
    $btc         = esc_attr( $opts['btn_text_color'] );
    $hover_color = esc_attr( moh_auto_hover_color( $opts['btn_color'] ) );
    $msg_size    = intval( $opts['msg_font_size'] );
    $btn_size    = intval( $opts['btn_font_size'] );
    ?>
    <style id="moh-top-bar-css">
    #moh-top-announcement-bar {
        background: <?php echo $bg; ?>;
        color: <?php echo $tc; ?>;
        width: 100%;
        padding: 10px 24px;
        box-sizing: border-box;

        /* Flex: content block centered, button hugs the right side of text */
        display: flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;

        font-size: <?php echo $msg_size; ?>px;
        font-family: inherit;
        line-height: 1.4;
        position: relative;
        z-index: 99999;
    }
    #moh-top-announcement-bar .moh-bar-message {
        /* No flex-grow — so button sits right next to text, not pushed to far right */
        flex: 0 1 auto;
        min-width: 0;
        text-align: center;
    }
    #moh-top-announcement-bar .moh-bar-btn {
        display: inline-block;
        background: <?php echo $bc; ?>;
        color: <?php echo $btc; ?> !important;
        padding: 7px 22px;
        border-radius: 4px;
        text-decoration: none !important;
        font-weight: 700;
        font-size: <?php echo $btn_size; ?>px;
        white-space: nowrap;
        flex-shrink: 0;
        margin-left: 20px;  /* 20px gap between end of text and button */

        /* Smooth hover transition */
        background-color: <?php echo $bc; ?>;
        transition: background-color 0.2s ease;
        border: none;
        cursor: pointer;
    }
    #moh-top-announcement-bar .moh-bar-btn:hover,
    #moh-top-announcement-bar .moh-bar-btn:focus {
        background-color: <?php echo $hover_color; ?> !important;
        color: <?php echo $btc; ?> !important;
        text-decoration: none !important;
    }

    /* ── Responsive: stack vertically on small screens ── */
    @media (max-width: 600px) {
        #moh-top-announcement-bar {
            flex-direction: column;
            gap: 10px;
            padding: 12px 16px;
            text-align: center;
        }
        #moh-top-announcement-bar .moh-bar-btn {
            margin-left: 0;
        }
    }

    /* Ensure Divi doesn't add extra top offset */
    body.et_divi_theme #page-container,
    body.divi #page-container {
        margin-top: 0 !important;
    }
    </style>
    <?php
}

/* ──────────────────────────────────────────────
   3. FRONT-END HTML OUTPUT
─────────────────────────────────────────────── */

add_action( 'wp_body_open', 'moh_top_bar_html', 1 );
add_action( 'wp_footer',    'moh_top_bar_js_fallback' );

function moh_top_bar_html() {
    $opts = get_option( 'moh_top_bar_options', moh_top_bar_defaults() );
    if ( empty( $opts['enabled'] ) ) return;

    $message  = esc_html( $opts['message'] );
    $btn_text = esc_html( $opts['btn_text'] );
    $btn_url  = esc_url( $opts['btn_url'] );
    $target   = ! empty( $opts['btn_new_tab'] ) ? ' target="_blank" rel="noopener noreferrer"' : '';

    echo '<div id="moh-top-announcement-bar" role="banner" aria-label="Announcement">';
    echo '<span class="moh-bar-message">' . $message . '</span>';
    if ( $btn_text && $btn_url ) {
        echo '<a class="moh-bar-btn" href="' . $btn_url . '"' . $target . '>' . $btn_text . '</a>';
    }
    echo '</div>';

    add_action( 'wp_footer', function() {
        echo '<script>window._mohBarRendered = true;</script>';
    }, 1 );
}

function moh_top_bar_js_fallback() {
    $opts = get_option( 'moh_top_bar_options', moh_top_bar_defaults() );
    if ( empty( $opts['enabled'] ) ) return;
    if ( did_action( 'wp_body_open' ) ) return;

    $message  = esc_js( $opts['message'] );
    $btn_text = esc_js( $opts['btn_text'] );
    $btn_url  = esc_js( esc_url( $opts['btn_url'] ) );
    $target   = ! empty( $opts['btn_new_tab'] ) ? 'target="_blank" rel="noopener noreferrer"' : '';
    $btn_html = ( $btn_text && $btn_url )
        ? '<a class=\"moh-bar-btn\" href=\"' . $btn_url . '\" ' . $target . '>' . $btn_text . '</a>'
        : '';
    ?>
    <script>
    if (!window._mohBarRendered) {
        var bar = document.createElement('div');
        bar.id = 'moh-top-announcement-bar';
        bar.setAttribute('role', 'banner');
        bar.setAttribute('aria-label', 'Announcement');
        bar.innerHTML = '<span class="moh-bar-message"><?php echo $message; ?></span><?php echo $btn_html; ?>';
        document.body.insertBefore(bar, document.body.firstChild);
    }
    </script>
    <?php
}
