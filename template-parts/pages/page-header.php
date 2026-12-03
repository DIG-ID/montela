<?php
/**
 * Page header: the page title on a sage band, under the header — for pages
 * without a hero (the default page template — Datenschutz, AGB —, the
 * Impressum and the Guest Folder templates).
 *
 * The header sits over the band's top; the top padding (the header's 110 /
 * 136px + 22) keeps a long title clear of it, the band growing instead.
 *
 * Figma: Impressum desktop 5426:5833, tablet 5617:26635, mobile 5617:26598;
 * Datenschutz 5426:5647; AGB 5846:19127.
 *
 * @package montela
 * @subpackage Section
 * @since 1.0.0
 */

?>
<header class="page-header flex items-end min-h-[256px] pt-[132px] pb-14 bg-montela-sage text-montela-cream md:min-h-[384px] md:pt-[158px] md:pb-[58px] xl:min-h-[600px] xl:pb-[151px]">
	<div class="theme-container w-full">
		<div class="theme-grid">
			<h1 class="title-h1 page-header__title col-span-full xl:col-start-2 xl:col-span-11"><?php echo montela_text( get_the_title() ); ?></h1>
		</div>
	</div>
</header>
