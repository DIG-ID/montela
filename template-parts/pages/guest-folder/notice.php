<?php
/**
 * Guest folder — the "Haben Sie Fragen?" box: a framed, centred paragraph
 * between the intro and the topics, with a bold first line and a link to
 * the reception's opening hours.
 *
 * Fields: tab "Questions box" of acf-json/group_page_guest_folder.json.
 * Figma: desktop 5895:18582, tablet 5895:23428, mobile 5895:22755.
 *
 * @package montela
 * @subpackage Section
 * @since 1.65.0
 */

if ( ! function_exists( 'get_field' ) ) {
	return;
}

$notice_title = get_field( 'section_guest_notice_title' );
$notice_text  = get_field( 'section_guest_notice_text' );

if ( ! $notice_title && ! $notice_text ) {
	return;
}

$notice_title_id = wp_unique_id( 'section-guest-notice-title-' );
?>
<section class="section-guest-notice mb-[128px] md:mb-[192px] text-montela-walnut"<?php echo $notice_title ? ' aria-labelledby="' . esc_attr( $notice_title_id ) . '"' : ''; ?>>
	<div class="theme-container">
		<div class="theme-grid">
			<div class="section-guest-notice__box body-intro anim-fade-up col-span-full border border-montela-walnut px-[35px] py-[60px] text-center md:px-[121px] md:py-[38px] xl:col-start-3 xl:col-span-8 xl:border-montela-sage xl:px-[93px] xl:py-[71px]">
				<?php if ( $notice_title ) : ?>
					<h2 id="<?php echo esc_attr( $notice_title_id ); ?>" class="section-guest-notice__title font-bold"><?php echo montela_text( $notice_title ); ?></h2>
				<?php endif; ?>
				<?php if ( $notice_text ) : ?>
					<div class="section-guest-notice__text"><?php echo wp_kses_post( $notice_text ); ?></div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>
