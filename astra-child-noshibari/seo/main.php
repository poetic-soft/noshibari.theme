<?php
/**
 * Plugin Name: Noshibari Art SEO & Performance Optimizer
 * Description: Inyecta meta descripciones, esquemas Schema.org JSON-LD (Person, EducationalOrganization, Course), directivas noindex, optimización de scripts y generación automática de WebP.
 * Version: 1.4.0
 * Author: Noshibari Art
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Prevenir doble ejecución si se carga desde el tema y desde mu-plugins
if ( defined( 'NOSHIBARI_SEO_LOADED' ) ) {
    return;
}
define( 'NOSHIBARI_SEO_LOADED', true );

// ==========================================
// 1. ELIMINAR CABECERA X-POWERED-BY
// ==========================================
add_action( 'send_headers', function() {
    if ( ! headers_sent() ) {
        header_remove( 'X-Powered-By' );
    }
}, 1 );

// ==========================================
// 2. META ETIQUETAS Y SCHEMA.ORG EN <HEAD>
// ==========================================
add_action( 'wp_head', 'noshibari_seo_head_output', 1 );

if ( ! function_exists( 'noshibari_seo_head_output' ) ) {
    function noshibari_seo_head_output() {
        if ( is_front_page() || is_home() ) {
            // Preload de la imagen LCP en la Home para acelerar el móvil
            echo "\n<!-- Noshibari SEO: Preload LCP Hero Image -->\n";
            echo '<link rel="preload" as="image" href="https://noshibari.art/wp-content/uploads/sites/5/2024/01/amantis-b-1024x467.png" imagesrcset="https://noshibari.art/wp-content/uploads/sites/5/2024/01/amantis-b-1024x467.png 1024w, https://noshibari.art/wp-content/uploads/sites/5/2024/01/amantis-b-768x350.png 768w, https://noshibari.art/wp-content/uploads/sites/5/2024/01/amantis-b-600x274.png 600w, https://noshibari.art/wp-content/uploads/sites/5/2024/01/amantis-b-300x137.png 300w" imagesizes="(max-width: 1024px) 100vw, 1024px" fetchpriority="high" />' . "\n";
            // Prefetch script de Analytics 
            echo '<link rel="dns-prefetch" href="https://www.googletagmanager.com" />' . "\n";
        }

        // Directivas noindex para páginas de sistema/carrito
        if ( is_page( array( 'shop-cart', 'pago', 'products', 'stripe-checkout-result' ) ) || ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
            echo "\n<!-- Noshibari SEO: Noindex para páginas de sistema/carrito -->\n";
            echo '<meta name="robots" content="noindex, follow" />' . "\n";
        }

        // Meta descripción On-Page
        $meta_desc = '';
        if ( is_front_page() || is_home() ) {
            $meta_desc = 'Espacio de creación, docencia y experimentación en shibari contemporáneo en Barcelona. Formación técnica, vivencial y artística con Alberto NoShibari.';
        } elseif ( is_page( 'alberto-noshibari' ) ) {
            $meta_desc = 'Trayectoria, linaje y visión de Alberto NoShibari. La cuerda como herramienta de exploración artística, psicológica y corporal en occidente contemporáneo.';
        } elseif ( is_page( 'clases-particulares-micro-talleres' ) ) {
            $meta_desc = 'Formación personalizada en shibari en Barcelona. Sesiones técnicas y sensoriales en grupos reducidos o individuales adaptadas a cada proceso.';
        } elseif ( is_page( 'espacios-de-trabajo' ) ) {
            $meta_desc = 'Áreas de formación y práctica de Noshibari Art: creación de sensaciones, técnica de cuerdas y mirada exterior en talleres continuos y monográficos.';
        } elseif ( is_page( 'suite-colombia' ) || is_page( array( 'estetica', 'liturgia', 'movimiento', 'performance', 'trance' ) ) ) {
            $meta_desc = 'Ciclo de formación integral en shibari compuesto por cinco módulos: estética, liturgia, movimiento, performance y trance.';
        } elseif ( is_page( 'ciclo-amantis' ) ) {
            $meta_desc = 'Exploración de las posibilidades de las cuerdas en los juegos eróticos y sensoriales en colaboración entre Amantis y Noshibari Art.';
        } elseif ( is_page( 'noshibari-lab' ) || is_page( 'noshibari-lab-online' ) ) {
            $meta_desc = 'Laboratorio de investigación, pensamiento y cruce interdisciplinar. Espacio de estudio sobre la otredad, el cuerpo y el arte con cuerdas.';
        } elseif ( is_page( 'colab' ) ) {
            $meta_desc = 'Colaboraciones artísticas, fotográficas, corporales y pedagógicas con Noshibari Art en Barcelona y proyectos internacionales.';
        } elseif ( is_page( array( 'eurix-autum', 'eurix-autumn-26' ) ) ) {
            $meta_desc = 'Participación de Alberto NoShibari y Alexandra Segura en EURIX Festival (Berlín). Investigación y performance de cuerdas en la escena europea.';
        } elseif ( is_singular() ) {
            global $post;
            if ( ! empty( $post->post_excerpt ) ) {
                $meta_desc = wp_strip_all_tags( $post->post_excerpt );
            } else {
                $excerpt = wp_trim_words( wp_strip_all_tags( $post->post_content ), 25, '...' );
                if ( ! empty( $excerpt ) ) {
                    $meta_desc = $excerpt;
                }
            }
        }

        if ( ! empty( $meta_desc ) ) {
            $meta_desc_clean = esc_attr( trim( preg_replace( '/\s+/', ' ', $meta_desc ) ) );
            echo "\n<!-- Noshibari SEO: Meta Descripción -->\n";
            echo '<meta name="description" content="' . $meta_desc_clean . '" />' . "\n";
            echo '<meta property="og:description" content="' . $meta_desc_clean . '" />' . "\n";
        }

        // Schema.org JSON-LD
        if ( is_front_page() || is_home() ) {
            $schema_org = array(
                '@context'    => 'https://schema.org',
                '@type'       => 'EducationalOrganization',
                '@id'         => 'https://noshibari.art/#organization',
                'name'        => 'Noshibari Art',
                'url'         => 'https://noshibari.art',
                'logo'        => 'https://noshibari.art/wp-content/uploads/sites/5/2024/01/cropped-noshibari-art-logo-white-270x270.png',
                'description' => 'Proyecto colectivo de experimentación y docencia en shibari contemporáneo y artes del cuerpo en Barcelona.',
                'founder'     => array(
                    '@type' => 'Person',
                    'name'  => 'Alberto NoShibari',
                    'url'   => 'https://noshibari.art/alberto-noshibari/',
                ),
                'address'     => array(
                    '@type'           => 'PostalAddress',
                    'addressLocality' => 'Barcelona',
                    'addressRegion'   => 'Cataluña',
                    'addressCountry'  => 'ES',
                ),
                'sameAs'      => array(
                    'https://instagram.com/noshibariart',
                ),
            );
            echo "\n<!-- Noshibari SEO: Schema EducationalOrganization -->\n";
            echo '<script type="application/ld+json">' . json_encode( $schema_org, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) . '</script>' . "\n";
        }

        if ( is_page( 'alberto-noshibari' ) ) {
            $schema_person = array(
                '@context'    => 'https://schema.org',
                '@type'       => 'Person',
                '@id'         => 'https://noshibari.art/alberto-noshibari/#person',
                'name'        => 'Alberto NoShibari',
                'url'         => 'https://noshibari.art/alberto-noshibari/',
                'jobTitle'    => 'Artista, Formador e Investigador de Shibari',
                'worksFor'    => array(
                    '@type' => 'Organization',
                    'name'  => 'Noshibari Art',
                    'url'   => 'https://noshibari.art',
                ),
                'knowsAbout'  => array(
                    'Shibari',
                    'Kinbaku',
                    'Performance Art',
                    'Filosofía de la Otredad',
                ),
                'description' => 'Formador, artista e investigador de cuerdas. Desarrolla la filosofía NOSHIBARI, integrando linaje japonés con pensamiento contemporáneo, mestizaje escénico y exploración corporal.',
                'sameAs'      => array(
                    'https://instagram.com/noshibariart',
                ),
            );
            echo "\n<!-- Noshibari SEO: Schema Person -->\n";
            echo '<script type="application/ld+json">' . json_encode( $schema_person, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) . '</script>' . "\n";
        }

        if ( is_page( 'clases-particulares-micro-talleres' ) || is_page( 'suite-colombia' ) ) {
            $schema_course = array(
                '@context'         => 'https://schema.org',
                '@type'            => 'Course',
                'name'             => is_page( 'suite-colombia' ) ? 'Suite Colombia — Ciclo Formativo de Shibari' : 'Cursos y Talleres de Shibari en Barcelona',
                'description'      => is_page( 'suite-colombia' ) ? 'Ciclo de formación integral compuesto por cinco talleres temáticos: estética, liturgia, movimiento, performance y trance.' : 'Formación vivencial en shibari contemporáneo estructurada en tres áreas: sensación, técnica y mirada exterior.',
                'provider'         => array(
                    '@type'  => 'Organization',
                    'name'   => 'Noshibari Art',
                    'sameAs' => 'https://noshibari.art',
                ),
                'instructor'       => array(
                    '@type' => 'Person',
                    'name'  => 'Alberto NoShibari',
                ),
                'hasCourseInstance' => array(
                    '@type'      => 'CourseInstance',
                    'courseMode' => 'InPerson',
                    'location'   => array(
                        '@type'   => 'Place',
                        'name'    => 'Estudio Noshibari Art',
                        'address' => array(
                            '@type'           => 'PostalAddress',
                            'addressLocality' => 'Barcelona',
                            'addressCountry'  => 'ES',
                        ),
                    ),
                ),
            );
            echo "\n<!-- Noshibari SEO: Schema Course -->\n";
            echo '<script type="application/ld+json">' . json_encode( $schema_course, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) . '</script>' . "\n";
        }
    }
}

// ==========================================
// 3. ASEGURAR ATRIBUTO ALT EN IMÁGENES COVER
// ==========================================
add_filter( 'render_block', function( $block_content, $block ) {
    if ( ! empty( $block['blockName'] ) && $block['blockName'] === 'core/cover' ) {
        if ( strpos( $block_content, 'alt=""' ) !== false ) {
            $block_content = str_replace( 'alt=""', 'alt="Alberto NoShibari en escena de cuerdas — Manifiesto NOSHIBARI"', $block_content );
        }
    }
    return $block_content;
}, 10, 2 );

// ==========================================
// 4. LIMPIEZA DE ASSETS REDUNDANTES
// ==========================================
add_action( 'wp_enqueue_scripts', function() {
    $is_wc = false;
    if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) $is_wc = true;
    if ( function_exists( 'is_cart' ) && is_cart() ) $is_wc = true;
    if ( function_exists( 'is_checkout' ) && is_checkout() ) $is_wc = true;
    if ( function_exists( 'is_product' ) && is_product() ) $is_wc = true;
    if ( function_exists( 'is_account_page' ) && is_account_page() ) $is_wc = true;

    if ( ! $is_wc ) {
        wp_dequeue_script( 'woocommerce' );
        wp_dequeue_script( 'wc-add-to-cart' );
        wp_dequeue_script( 'wc-cart-fragments' );
        wp_dequeue_script( 'wc-order-attribution' );
        wp_dequeue_script( 'sourcebuster-js' );
        wp_dequeue_script( 'wc-js-cookie' );
        wp_dequeue_script( 'wc-jquery-blockui' );
        wp_dequeue_script( 'googlesitekit-events-provider-woocommerce' );

        wp_dequeue_style( 'woocommerce-layout' );
        wp_dequeue_style( 'woocommerce-smallscreen' );
        wp_dequeue_style( 'woocommerce-general' );
        wp_dequeue_style( 'woocommerce-inline' );
    }

    if ( is_front_page() ) {
        wp_dequeue_script( 'google-sign-in-with-google' );
        wp_dequeue_script( 'googlesitekit-events-provider-woocommerce' );
    }
}, 999 );

// ==========================================
// 5. CARGA DIFERIDA (DEFER) PARA SCRIPTS
// ==========================================
add_filter( 'script_loader_tag', function( $tag, $handle, $src ) {
    if ( is_admin() ) {
        return $tag;
    }
    if ( strpos( $tag, 'defer' ) !== false || strpos( $tag, 'async' ) !== false ) {
        return $tag;
    }
    return str_replace( ' src=', ' defer src=', $tag );
}, 10, 3 );

// ==========================================
// 6. BLOQUEO DE SCRIPTS DE GOOGLE SITE KIT
// ==========================================
add_filter( 'googlesitekit_sign-in-with-google_tag_blocked', '__return_true' );
add_filter( 'googlesitekit_tagmanager_tag_blocked', '__return_true' );

// ==========================================
// 7. GENERACIÓN AUTOMÁTICA DE WEBP EN SUBIDAS
// ==========================================
add_filter( 'wp_generate_attachment_metadata', function( $metadata, $attachment_id ) {
    $file_path = get_attached_file( $attachment_id );
    if ( ! $file_path || ! file_exists( $file_path ) ) {
        return $metadata;
    }

    noshibari_make_webp_file( $file_path );

    if ( ! empty( $metadata['sizes'] ) && is_array( $metadata['sizes'] ) ) {
        $base_dir = dirname( $file_path );
        foreach ( $metadata['sizes'] as $size ) {
            if ( ! empty( $size['file'] ) ) {
                $thumb_path = $base_dir . '/' . $size['file'];
                noshibari_make_webp_file( $thumb_path );
            }
        }
    }
    return $metadata;
}, 10, 2 );

if ( ! function_exists( 'noshibari_make_webp_file' ) ) {
    function noshibari_make_webp_file( $path ) {
        if ( ! file_exists( $path ) ) {
            return;
        }
        $ext = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
        if ( ! in_array( $ext, array( 'jpg', 'jpeg', 'png' ), true ) ) {
            return;
        }
        $webp_path = $path . '.webp';
        if ( file_exists( $webp_path ) ) {
            return;
        }

        if ( extension_loaded( 'imagick' ) ) {
            try {
                $im = new Imagick( $path );
                $im->setImageFormat( 'webp' );
                $im->setImageCompressionQuality( 86 );
                $im->setOption( 'webp:method', '6' );
                $im->setOption( 'webp:lossless', 'false' );
                $im->writeImage( $webp_path );
                $im->clear();
                $im->destroy();
                return;
            } catch ( Exception $e ) {}
        }

        if ( function_exists( 'imagewebp' ) ) {
            $img = null;
            if ( $ext === 'png' ) {
                $img = @imagecreatefrompng( $path );
                if ( $img ) {
                    imagepalettetotruecolor( $img );
                    imagealphablending( $img, true );
                    imagesavealpha( $img, true );
                }
            } else {
                $img = @imagecreatefromjpeg( $path );
            }
            if ( $img ) {
                @imagewebp( $img, $webp_path, 86 );
                @imagedestroy( $img );
            }
        }
    }
}

// ==========================================
// 8. ATRIBUTOS TITLE EN TODOS LOS ENLACES <a>
// ==========================================
if ( ! function_exists( 'noshibari_add_link_titles' ) ) {
    function noshibari_add_link_titles( $buffer ) {
        if ( is_admin() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
            return $buffer;
        }
        return preg_replace_callback( '/<a\b(?![^>]*\btitle=)([^>]*)>(.*?)<\/a>/is', function( $matches ) {
            $attrs = $matches[1];
            $inner = $matches[2];
            $clean_text = trim( wp_strip_all_tags( $inner ) );
            
            $href = '';
            if ( preg_match( '/\bhref=[\'"]([^\'"]*)[\'"]/i', $attrs, $hm ) ) {
                $href = trim( $hm[1] );
            }

            $title = '';
            if ( $href === '#content' ) {
                $title = 'Saltar directamente al contenido principal';
            } elseif ( $href === 'https://noshibari.art/' || $href === '/' || $href === 'https://noshibari.art' ) {
                $title = 'Noshibari Art — Inicio';
            } elseif ( strpos( $href, 'instagram.com/noshibariart' ) !== false || ( strpos( $href, 'instagram.com' ) !== false && empty( $clean_text ) ) ) {
                $title = 'Síguenos en Instagram @noshibariart';
            } elseif ( strpos( $href, 'instagram.com/maoe' ) !== false ) {
                $title = 'Fotografía por @maoe.fotografia en Instagram';
            } elseif ( strpos( $href, 'facebook.com' ) !== false ) {
                $title = 'Noshibari Art en Facebook';
            } elseif ( strpos( $href, 'x.com' ) !== false || strpos( $href, 'twitter.com' ) !== false ) {
                $title = 'Noshibari Art en X';
            } elseif ( strpos( $href, 'clases-particulares' ) !== false ) {
                $title = 'Información sobre Clases Particulares y Micro Talleres';
            } elseif ( strpos( $href, 'alberto-noshibari' ) !== false ) {
                $title = 'Alberto NoShibari — Trayectoria y Manifiesto';
            } elseif ( strpos( $href, 'ciclo-amantis' ) !== false ) {
                $title = 'Exploración en el Ciclo Amantis-Noshibari';
            } elseif ( strpos( $href, 'kinbakuworld' ) !== false ) {
                $title = 'Perfil de Noshibari Art en Kinbaku World';
            } elseif ( strpos( $href, 'shibariatlas' ) !== false ) {
                $title = 'Perfil de Alberto NoShibari en Shibari Atlas';
            } elseif ( strpos( $href, 'eurix' ) !== false ) {
                $title = 'Alberto NoShibari en EURIX Festival (Berlín)';
            } elseif ( strpos( $href, 'suite-colombia' ) !== false ) {
                $title = 'Suite Colombia — Ciclo Formativo de Shibari';
            } elseif ( strpos( $href, 'noshibari-lab' ) !== false ) {
                $title = 'Noshibari Lab — Investigación y Otredad';
            } elseif ( strpos( $href, 'colab' ) !== false ) {
                $title = 'Colaboraciones artísticas y docentes';
            } elseif ( strpos( $href, 'espacios-de-trabajo' ) !== false ) {
                $title = 'Espacios de trabajo y formación';
            } elseif ( strpos( $href, 'email-protection' ) !== false || strpos( $clean_text, '@' ) !== false || strpos( $href, 'mailto:' ) !== false ) {
                $title = 'Contactar por correo electrónico (noshibariart@gmail.com)';
            } elseif ( ! empty( $clean_text ) ) {
                $title = $clean_text;
            } else {
                $title = 'Noshibari Art';
            }

            return '<a' . $attrs . ' title="' . esc_attr( $title ) . '">' . $inner . '</a>';
        }, $buffer );
    }
}

add_action( 'template_redirect', function() {
    if ( ! is_admin() && ! is_feed() ) {
        ob_start( 'noshibari_add_link_titles' );
    }
}, 1 );

// ==========================================
// 9. NEGOCIACIÓN DE CONTENIDOS PARA AGENTES IA (MARKDOWN)
// ==========================================
add_action( 'template_redirect', function() {
    if ( is_admin() || is_feed() || wp_doing_ajax() || wp_doing_cron() ) {
        return;
    }

    $accept         = isset( $_SERVER['HTTP_ACCEPT'] ) ? $_SERVER['HTTP_ACCEPT'] : '';
    $wants_markdown = ( strpos( $accept, 'text/markdown' ) !== false || ( isset( $_GET['format'] ) && $_GET['format'] === 'markdown' ) );

    if ( ! $wants_markdown ) {
        if ( ! headers_sent() ) {
            header( 'Link: <' . esc_url_raw( home_url( '/llms.txt' ) ) . '>; rel="alternate"; type="text/markdown"' );
        }
        return;
    }

    if ( headers_sent() ) {
        return;
    }

    header( 'Content-Type: text/markdown; charset=utf-8' );

    if ( is_front_page() || is_home() ) {
        $llms_file = ABSPATH . 'llms.txt';
        if ( file_exists( $llms_file ) ) {
            readfile( $llms_file );
        }
        exit;
    }

    if ( is_singular() ) {
        $post = get_queried_object();
        if ( $post instanceof WP_Post ) {
            echo '# ' . wp_strip_all_tags( get_the_title( $post ) ) . "\n\n";
            $excerpt = get_the_excerpt( $post );
            if ( ! empty( $excerpt ) ) {
                echo '> ' . wp_strip_all_tags( $excerpt ) . "\n\n";
            }
            echo wp_strip_all_tags( $post->post_content ) . "\n";
        }
    }

    exit;
}, 20 );
