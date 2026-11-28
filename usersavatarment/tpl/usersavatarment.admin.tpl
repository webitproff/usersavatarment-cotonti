<!-- BEGIN: MAIN -->
<!--
/**
 * Avatars, covers and photo galleries for users plugin for Cotonti v1.+, PHP v8.5+, MySQL-8.4+
 *
 * Filename: usersavatarment.admin.tpl
 *
 * Path:     plugins/usersavatarment/tpl/usersavatarment.admin.tpl
 * Purpose:  Admin panel template (Bootstrap 5.3): statistics, server capabilities, image types,
 *           latest uploads moderation, maintenance tools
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
{FILE "{PHP.cfg.system_dir}/admin/tpl/warnings.tpl"}

<div class="container-fluid px-0 uam-admin">

	<!-- Statistics -->
	<div class="row g-3 mb-4">
		<div class="col-6 col-lg-3">
			<div class="card h-100 text-center"><div class="card-body">
				<div class="display-6 fw-semibold">{STAT_COUNT}</div>
				<div class="text-body-secondary small">{PHP.L.usersavatarment_stat_images}</div>
			</div></div>
		</div>
		<div class="col-6 col-lg-3">
			<div class="card h-100 text-center"><div class="card-body">
				<div class="display-6 fw-semibold">{STAT_USERS}</div>
				<div class="text-body-secondary small">{PHP.L.usersavatarment_stat_users}</div>
			</div></div>
		</div>
		<div class="col-6 col-lg-3">
			<div class="card h-100 text-center"><div class="card-body">
				<div class="display-6 fw-semibold">{STAT_MB} <small class="fs-6">MB</small></div>
				<div class="text-body-secondary small">{PHP.L.usersavatarment_stat_disk}</div>
			</div></div>
		</div>
		<div class="col-6 col-lg-3">
			<div class="card h-100 text-center"><div class="card-body">
				<div class="display-6 fw-semibold text-success">-{STAT_SAVED}%</div>
				<div class="text-body-secondary small">{PHP.L.usersavatarment_stat_saved}</div>
			</div></div>
		</div>
	</div>

	<div class="row g-4 mb-4">
		<!-- Capabilities -->
		<div class="col-lg-5">
			<div class="card h-100">
				<div class="card-header fw-semibold">{PHP.L.usersavatarment_caps}</div>
				<ul class="list-group list-group-flush">
					<!-- BEGIN: CAP -->
					<li class="list-group-item d-flex justify-content-between align-items-center">
						<span>{CAP_LABEL} <span class="text-body-secondary small">{CAP_VALUE}</span></span>
						{CAP_BADGE}
					</li>
					<!-- END: CAP -->
				</ul>
				<div class="card-footer small text-body-secondary">
					{PHP.L.usersavatarment_max_upload}: <strong>{MAX_MB} MB</strong>
				</div>
			</div>
		</div>

		<!-- Formats -->
		<div class="col-lg-7">
			<div class="card h-100">
				<div class="card-header fw-semibold">{PHP.L.usersavatarment_formats}</div>
				<div class="card-body small">
					<p class="mb-1"><span class="badge text-bg-success">{PHP.L.usersavatarment_whitelist}</span></p>
					<p class="font-monospace">{WHITELIST}</p>
					<p class="mb-1"><span class="badge text-bg-danger">{PHP.L.usersavatarment_blacklist}</span></p>
					<p class="font-monospace mb-2">{BLACKLIST}</p>
					<p class="text-body-secondary mb-0">{PHP.L.usersavatarment_formats_hint}</p>
				</div>
			</div>
		</div>
	</div>

	<!-- Image types -->
	<div class="card mb-4">
		<div class="card-header fw-semibold">{PHP.L.usersavatarment_types}</div>
		<div class="table-responsive">
			<table class="table table-sm align-middle mb-0">
				<thead class="table-light">
					<tr>
						<th>{PHP.L.usersavatarment_code}</th>
						<th>{PHP.L.usersavatarment_name}</th>
						<th style="width:90px">{PHP.L.usersavatarment_width}</th>
						<th style="width:90px">{PHP.L.usersavatarment_height}</th>
						<th>{PHP.L.usersavatarment_ratio}</th>
						<th style="width:80px">{PHP.L.usersavatarment_max_items}</th>
						<th style="width:90px">{PHP.L.usersavatarment_minpx}</th>
						<th>{PHP.L.usersavatarment_shape}</th>
						<th style="width:70px">{PHP.L.usersavatarment_sort}</th>
						<th class="text-center">{PHP.L.usersavatarment_on}</th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<!-- BEGIN: TYPE -->
					<tr>
						<td><form action="{T_ACTION}" method="post" id="uam-t-{T_CODE}">{XP}<input type="hidden" name="uat_code" value="{T_CODE}"></form><code>{T_CODE}</code><div class="small text-body-secondary">{T_COUNT} {PHP.L.usersavatarment_stat_images_short}</div></td>
						<td><input form="uam-t-{T_CODE}" type="text" name="uat_title" value="{T_TITLE}" maxlength="64" class="form-control form-control-sm"></td>
						<td><input form="uam-t-{T_CODE}" type="number" name="uat_width" value="{T_WIDTH}" min="32" max="4096" class="form-control form-control-sm"></td>
						<td><input form="uam-t-{T_CODE}" type="number" name="uat_height" value="{T_HEIGHT}" min="32" max="4096" class="form-control form-control-sm"></td>
						<td><select form="uam-t-{T_CODE}" name="uat_ratio" class="form-select form-select-sm">{T_RATIO_OPTIONS}</select></td>
						<td><input form="uam-t-{T_CODE}" type="number" name="uat_max_items" value="{T_MAX}" min="1" max="100" class="form-control form-control-sm"></td>
						<td><input form="uam-t-{T_CODE}" type="number" name="uat_minpx" value="{T_MINPX}" min="16" max="2048" class="form-control form-control-sm"></td>
						<td><select form="uam-t-{T_CODE}" name="uat_shape" class="form-select form-select-sm">{T_SHAPE_OPTIONS}</select></td>
						<td><input form="uam-t-{T_CODE}" type="number" name="uat_sort" value="{T_SORT}" class="form-control form-control-sm"></td>
						<td class="text-center"><input form="uam-t-{T_CODE}" type="checkbox" name="uat_enabled" value="1" class="form-check-input"{T_ENABLED_CHECKED}></td>
						<td class="text-nowrap">
							<button form="uam-t-{T_CODE}" type="submit" class="btn btn-sm btn-primary">{PHP.L.Update}</button>
							<form action="{T_REMOVE_ACTION}" method="post" class="d-inline" onsubmit="return confirm('{PHP.L.usersavatarment_confirm_type_remove}');">
								{XP}
								<input type="hidden" name="uat_code" value="{T_CODE}">
								<button type="submit" class="btn btn-sm btn-outline-danger">{PHP.L.Delete}</button>
							</form>
						</td>
					</tr>
					<!-- END: TYPE -->
				</tbody>
				<tfoot class="table-light">
					<tr>
						<td><form action="{FORM_ADD_ACTION}" method="post" id="uam-t-new">{XP}</form><input form="uam-t-new" type="text" name="uat_code" placeholder="code" pattern="[a-z][a-z0-9_]{1,31}" required class="form-control form-control-sm"></td>
						<td><input form="uam-t-new" type="text" name="uat_title" placeholder="{PHP.L.usersavatarment_name}" maxlength="64" class="form-control form-control-sm"></td>
						<td><input form="uam-t-new" type="number" name="uat_width" value="800" min="32" max="4096" class="form-control form-control-sm"></td>
						<td><input form="uam-t-new" type="number" name="uat_height" value="800" min="32" max="4096" class="form-control form-control-sm"></td>
						<td><select form="uam-t-new" name="uat_ratio" class="form-select form-select-sm">{NEW_RATIO_OPTIONS}</select></td>
						<td><input form="uam-t-new" type="number" name="uat_max_items" value="1" min="1" max="100" class="form-control form-control-sm"></td>
						<td><input form="uam-t-new" type="number" name="uat_minpx" value="64" min="16" max="2048" class="form-control form-control-sm"></td>
						<td><select form="uam-t-new" name="uat_shape" class="form-select form-select-sm">{NEW_SHAPE_OPTIONS}</select></td>
						<td><input form="uam-t-new" type="number" name="uat_sort" value="50" class="form-control form-control-sm"></td>
						<td class="text-center"><input form="uam-t-new" type="checkbox" name="uat_enabled" value="1" class="form-check-input" checked></td>
						<td><button form="uam-t-new" type="submit" class="btn btn-sm btn-success">{PHP.L.Add}</button></td>
					</tr>
				</tfoot>
			</table>
		</div>
		<div class="card-footer small text-body-secondary">{PHP.L.usersavatarment_types_hint}</div>
	</div>

	<!-- Maintenance -->
	<div class="row g-4 mb-4">
		<div class="col-lg-4">
			<div class="card h-100"><div class="card-body">
				<h2 class="h6">{PHP.L.usersavatarment_import}</h2>
				<p class="small text-body-secondary">{PHP.L.usersavatarment_import_hint}</p>
				<form action="{FORM_IMPORT_ACTION}" method="post">
					{XP}
					<input type="hidden" name="after" value="{IMPORT_AFTER}">
					<button type="submit" class="btn btn-outline-primary btn-sm">{PHP.L.usersavatarment_import_run}</button>
					<!-- IF {IMPORT_AFTER} > 0 --><span class="small text-body-secondary ms-2">{PHP.L.usersavatarment_import_continue} #{IMPORT_AFTER}</span><!-- ENDIF -->
				</form>
			</div></div>
		</div>
		<div class="col-lg-4">
			<div class="card h-100"><div class="card-body">
				<h2 class="h6">{PHP.L.usersavatarment_reorg}</h2>
				<p class="small text-body-secondary">{PHP.L.usersavatarment_reorg_hint}</p>
				<form action="{FORM_REORG_ACTION}" method="post">
					{XP}
					<input type="hidden" name="after" value="{REORG_AFTER}">
					<button type="submit" class="btn btn-outline-primary btn-sm">{PHP.L.usersavatarment_reorg_run}</button>
					<!-- IF {REORG_AFTER} > 0 --><span class="small text-body-secondary ms-2">{PHP.L.usersavatarment_import_continue} #{REORG_AFTER}</span><!-- ENDIF -->
				</form>
			</div></div>
		</div>
		<div class="col-lg-4">
			<div class="card h-100"><div class="card-body">
				<h2 class="h6">{PHP.L.usersavatarment_cleanup}</h2>
				<p class="small text-body-secondary">{PHP.L.usersavatarment_cleanup_hint}</p>
				<form action="{FORM_CLEANUP_ACTION}" method="post">
					{XP}
					<button type="submit" class="btn btn-outline-secondary btn-sm">{PHP.L.usersavatarment_cleanup_run}</button>
				</form>
			</div></div>
		</div>
	</div>

	<!-- Latest uploads -->
	<div class="card">
		<div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
			<span class="fw-semibold">{PHP.L.usersavatarment_recent}</span>
			<form method="get" action="admin.php" class="d-flex gap-2">
				<input type="hidden" name="m" value="other">
				<input type="hidden" name="p" value="usersavatarment">
				<input type="number" name="uid" value="{FILTER_UID}" min="1" placeholder="{PHP.L.usersavatarment_filter_uid}" class="form-control form-control-sm" style="width:130px">
				<button type="submit" class="btn btn-sm btn-outline-primary">{PHP.L.Search}</button>
				<a href="{FILTER_RESET_URL}" class="btn btn-sm btn-outline-secondary">&times;</a>
			</form>
		</div>
		<div class="table-responsive">
			<table class="table table-sm table-hover align-middle mb-0">
				<tbody>
					<!-- BEGIN: RECENT -->
					<tr>
						<td style="width:72px"><a href="{R_URL}" target="_blank" rel="noopener"><img src="{R_THUMB}" alt="" width="56" height="56" class="rounded object-fit-cover" loading="lazy"></a></td>
						<td>
							<a href="{R_USER_URL}" class="fw-semibold text-decoration-none">{R_USER}</a> <span class="text-body-secondary small">#{R_USER_ID}</span>
							<div class="small text-body-secondary">{R_DATE} &middot; {R_IP}</div>
						</td>
						<td><span class="badge text-bg-light border">{R_TYPE}</span><!-- IF {R_ACTIVE} --> <span class="badge text-bg-primary">&#9733;</span><!-- ENDIF --></td>
						<td class="small">{R_DIM}<div class="text-body-secondary">{R_KB} KB <span title="{PHP.L.usersavatarment_original}">&larr; {R_ORIG_KB} KB {R_FMT}</span></div></td>
						<td class="text-end">
							<form action="{R_ACTION}" method="post" onsubmit="return confirm('{PHP.L.usersavatarment_confirm_delete}');">
								{XP}
								<input type="hidden" name="uai_id" value="{R_ID}">
								<button type="submit" class="btn btn-sm btn-outline-danger">{PHP.L.Delete}</button>
							</form>
						</td>
					</tr>
					<!-- END: RECENT -->
				</tbody>
			</table>
		</div>
	</div>
</div>
<!-- END: MAIN -->
