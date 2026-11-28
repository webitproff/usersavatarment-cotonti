<!-- BEGIN: MAIN -->
<!--
/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.widget.tpl
 *
 * Path:     plugins/usersavatarment/tpl/usersavatarment.widget.tpl
 * Purpose:  Upload widget for the profile / user edit pages (Bootstrap 5.3 markup, no Bootstrap JS needed):
 *           profile header preview, one card per image type with drag&drop zone, queue, grid of images,
 *           crop dialog, lightbox and toast container. The UI is driven by js/usersavatarment.js,
 *           the item / queue markup lives in the <template> elements below, so a theme can restyle it.
 *
 * Source and updates   https://github.com/webitproff/usersavatarment
 *
 * Date: Nov 27, 2026
 *
 * @package usersavatarment
 * @version 2.1.0
 * @author webitproff
 * @copyright Copyright (c) webitproff 2026 | https://github.com/webitproff
 * @license BSD
 */
-->
<div class="uam" data-uam="{UAM_CONFIG}" data-uam-name="{UAM_USERNAME}">

	<!-- Live preview of the profile header -->
	<div class="uam-hero mb-4" data-uam-hero hidden>
		<div class="uam-hero-cover">
			<img src="" alt="" data-uam-hero-cover hidden>
			<button type="button" class="btn btn-sm btn-light uam-hero-btn" data-uam-pick="cover">
				<span data-icon="camera"></span> <span>{PHP.L.usersavatarment_change_cover}</span>
			</button>
		</div>
		<div class="uam-hero-avatar">
			<span data-uam-hero-avatar></span>
			<button type="button" class="btn btn-sm btn-light rounded-circle uam-hero-avatar-btn" data-uam-pick="avatar" title="{PHP.L.usersavatarment_change_avatar}" aria-label="{PHP.L.usersavatarment_change_avatar}">
				<span data-icon="camera"></span>
			</button>
		</div>
	</div>

	<div class="row g-3">
		<!-- BEGIN: TYPE -->
		<div class="col-12">
			<section class="card uam-card" data-uam-type="{TYPE_CODE}">
				<div class="card-header d-flex justify-content-between align-items-center">
					<h3 class="h6 mb-0">{TYPE_TITLE}</h3>
					<span class="badge text-bg-secondary" data-uam-counter></span>
				</div>
				<div class="card-body">
					<div class="uam-drop" data-uam-drop tabindex="0" role="button" aria-label="{PHP.L.usersavatarment_drop_title}">
						<span class="uam-drop-icon" data-icon="upload"></span>
						<div class="uam-drop-title">{PHP.L.usersavatarment_drop_title}</div>
						<div class="uam-drop-hint">
							{TYPE_WIDTH}&times;{TYPE_HEIGHT}px &middot; JPG, PNG, WebP, GIF, AVIF, HEIC &middot; {PHP.L.usersavatarment_up_to} {UAM_MAX_MB} MB
						</div>
						<div class="uam-drop-actions">
							<button type="button" class="btn btn-primary btn-sm" data-uam-choose><span data-icon="upload"></span> {PHP.L.usersavatarment_choose}</button>
							<button type="button" class="btn btn-outline-secondary btn-sm" data-uam-camera hidden><span data-icon="camera"></span> {PHP.L.usersavatarment_camera}</button>
						</div>
					</div>
					<input type="file" class="d-none" data-uam-input accept="{UAM_ACCEPT}" tabindex="-1">
					<input type="file" class="d-none" data-uam-camera-input accept="image/*" capture="user" tabindex="-1">

					<div class="uam-queue" data-uam-queue></div>
					<div class="uam-grid" data-uam-grid></div>
				</div>
			</section>
		</div>
		<!-- END: TYPE -->
	</div>

	<!-- Item markup (one image) -->
	<template data-uam-tpl="item">
		<figure class="uam-item" draggable="true">
			<button type="button" class="uam-item-view" data-act="view" title="{PHP.L.usersavatarment_js_view}"><img class="uam-item-img" alt=""></button>
			<span class="uam-item-badge badge text-bg-primary" hidden>&#9733; {PHP.L.usersavatarment_js_primary}</span>
			<div class="uam-item-bar btn-group btn-group-sm" role="group">
				<button type="button" class="btn btn-light" data-act="left" title="{PHP.L.usersavatarment_js_left}"><span data-icon="left"></span></button>
				<button type="button" class="btn btn-light" data-act="right" title="{PHP.L.usersavatarment_js_right}"><span data-icon="right"></span></button>
				<button type="button" class="btn btn-light" data-act="primary" title="{PHP.L.usersavatarment_js_setprimary}"><span data-icon="star"></span></button>
				<button type="button" class="btn btn-light" data-act="caption" title="{PHP.L.usersavatarment_js_caption}"><span data-icon="pencil"></span></button>
				<button type="button" class="btn btn-light text-danger" data-act="delete" title="{PHP.L.usersavatarment_js_delete}"><span data-icon="trash"></span></button>
			</div>
			<figcaption class="uam-item-caption"></figcaption>
			<div class="uam-item-meta"></div>
		</figure>
	</template>

	<!-- Upload queue row -->
	<template data-uam-tpl="queue">
		<div class="uam-q">
			<div class="d-flex justify-content-between align-items-center gap-2 mb-1">
				<span class="uam-q-name small text-truncate"></span>
				<span class="uam-q-state small text-body-secondary"></span>
				<button type="button" class="btn-close btn-sm" aria-label="{PHP.L.usersavatarment_js_cancel}"></button>
			</div>
			<div class="progress" style="height:6px"><div class="progress-bar" role="progressbar" style="width:0"></div></div>
		</div>
	</template>

	<!-- Crop dialog -->
	<div class="uam-modal" data-uam-crop hidden role="dialog" aria-modal="true" aria-labelledby="uam-crop-title">
		<div class="uam-modal-dialog">
			<div class="uam-modal-head">
				<h4 class="h6 mb-0" id="uam-crop-title" data-uam-crop-title>{PHP.L.usersavatarment_js_croptitle}</h4>
				<button type="button" class="btn-close" data-uam-crop-cancel aria-label="{PHP.L.usersavatarment_js_cancel}"></button>
			</div>
			<div class="uam-stage" data-uam-stage><canvas></canvas></div>
			<div class="uam-modal-tools">
				<button type="button" class="btn btn-outline-secondary btn-sm" data-uam-rot="-1" title="{PHP.L.usersavatarment_js_rotl}"><span data-icon="rotl"></span></button>
				<input type="range" class="form-range" min="0" max="100" value="0" step="1" data-uam-zoom aria-label="{PHP.L.usersavatarment_js_zoom}">
				<button type="button" class="btn btn-outline-secondary btn-sm" data-uam-rot="1" title="{PHP.L.usersavatarment_js_rotr}"><span data-icon="rotr"></span></button>
			</div>
			<div class="uam-modal-foot">
				<span class="small text-body-secondary me-auto">{PHP.L.usersavatarment_js_crophint}</span>
				<button type="button" class="btn btn-outline-secondary btn-sm" data-uam-crop-cancel>{PHP.L.usersavatarment_js_cancel}</button>
				<button type="button" class="btn btn-primary btn-sm" data-uam-crop-ok>{PHP.L.usersavatarment_js_apply}</button>
			</div>
		</div>
	</div>

	<!-- Lightbox -->
	<div class="uam-modal uam-lightbox" data-uam-lightbox hidden role="dialog" aria-modal="true">
		<button type="button" class="btn-close btn-close-white" data-uam-lightbox-close aria-label="{PHP.L.usersavatarment_js_cancel}"></button>
		<img src="" alt="">
	</div>

	<div class="uam-toasts" data-uam-toasts aria-live="polite"></div>
</div>
<!-- END: MAIN -->
