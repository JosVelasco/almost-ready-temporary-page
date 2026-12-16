<?php
/**
 * Template Name: Temporary Page
 * 
 * A blank template that only shows the page content without header/footer.
 *
 * @package AlmostReadyTemporaryPage
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue inline styles for the temporary page template.
 */
function artp_template_inline_styles() {
	wp_register_style( 'artp-template-style', false, array(), ARTP_VERSION );
	wp_enqueue_style( 'artp-template-style' );
	wp_add_inline_style(
		'artp-template-style',
		'body { margin: 0; padding: 0; }
		#wpadminbar { display: none !important; }
		html { margin-top: 0 !important; }
		html, body { height: 100%; }'
	);
}
add_action( 'wp_enqueue_scripts', 'artp_template_inline_styles' );

/*
 * Render the content before wp_head(), as core's block template canvas does:
 * block themes print the layout styles that blocks store while rendering
 * (grid, flex, custom content widths) in the head, so content rendered after
 * wp_head() would lose them.
 */
$artp_content = '';
while ( have_posts() ) :
	the_post();
	ob_start();
	the_content();
	$artp_content .= ob_get_clean();
endwhile;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
	<?php wp_body_open(); ?>
	<div class="wp-site-blocks">
		<?php echo $artp_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered post content, as the_content() prints it. ?>
	</div>
	<?php wp_footer(); ?>
</body>
</html>
