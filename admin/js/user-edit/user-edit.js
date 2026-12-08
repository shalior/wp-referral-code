import AjaxButton from "../AjaxButton";
import DeleteHandler from "./DeleteHandler";
import AddHandler from "./AddHandler";
import Swal from "sweetalert2";

const $ = jQuery;

function copyText(text) {
	if (navigator.clipboard && window.isSecureContext) {
		return navigator.clipboard.writeText(text).then(
			() => true,
			() => fallbackCopy(text)
		);
	}
	return Promise.resolve(fallbackCopy(text));
}

function fallbackCopy(text) {
	const textarea = document.createElement("textarea");
	textarea.value = text;
	textarea.setAttribute("readonly", "");
	textarea.style.position = "fixed";
	textarea.style.opacity = "0";
	textarea.style.pointerEvents = "none";
	document.body.appendChild(textarea);
	textarea.select();

	let ok = false;
	try {
		ok = document.execCommand("copy");
	} catch (err) {
		ok = false;
	}

	document.body.removeChild(textarea);
	return ok;
}

$(document).ready(() => {
	const config = window.WPReferralCode || {};
	const labels = config.labels || {};
	const removeLabel = labels.remove || "Remove";
	const copyLabel = labels.copy || "Copy";
	const copiedLabel = labels.copied || "Copied!";
	const copiedNotice = labels.copiedNotice || "Referral link copied to clipboard.";

	// Initialize Select2 user search.
	const searchUserSelect = $("#wrc-search-user-select");
	if (searchUserSelect.length && typeof searchUserSelect.select2 === "function") {
		const targetUserId = parseInt(searchUserSelect.data("user-id"), 10) || 0;
		searchUserSelect.select2({
			ajax: {
				url: ajaxurl,
				dataType: "json",
				delay: 250,
				data: function (params) {
					return {
						term: params.term,
						user_id: targetUserId,
						page: params.page || 1,
						action: "wp_referral_code_search_user_select2",
						nonce: config.nonceSearch || "",
					};
				},
			},
			width: "100%",
			placeholder: config.searchPlaceholder || "Search by name, username, or email…",
		});
	}

	// Copy referral link button.
	let copyTimer = null;
	$(".wrc-copy-ref-link").on("click", function () {
		const $btn = $(this);
		const text = $btn.data("copy-text");
		if (!text) {
			return;
		}

		copyText(String(text)).then((ok) => {
			if (!ok) {
				return;
			}

			if (copyTimer) {
				window.clearTimeout(copyTimer);
			}

			$btn.text(copiedLabel).addClass("is-copied");
			copyTimer = window.setTimeout(() => {
				$btn.text(copyLabel).removeClass("is-copied");
				copyTimer = null;
			}, 1500);

			if (window.wp && window.wp.a11y && typeof window.wp.a11y.speak === "function") {
				window.wp.a11y.speak(copiedNotice, "polite");
			}
		});
	});

	// Remove an invited user relation.
	$(".wrc-remove-relation").on("click", function (e) {
		e.preventDefault();
		const $button = $(this);
		const ajaxButton = new AjaxButton(
			$button,
			new DeleteHandler($button.data("user-id"), $button.data("referrer-id"))
		);

		ajaxButton.disable().loading("");
		ajaxButton.handle(
			() => {
				const $row = $button.closest(".wrc-invited-user-row");
				const $list = $row.closest(".wrc-invited-users-list");
				$row.remove();

				if ($list.length && $list.children(".wrc-invited-user-row").length === 0) {
					$list.attr("hidden", true);
					$list.siblings(".wrc-empty-state").removeAttr("hidden");
				}
			},
			(response) => {
				ajaxButton.enable().changeTextTo(removeLabel);
				if (response && response.event === "canceled") {
					return;
				}
				const errMsg =
					response && response.data && response.data.error
						? response.data.error
						: config.alert && config.alert.error
							? config.alert.error
							: "Something went wrong.";
				Swal.fire(
					(config.alert && config.alert.error) || "Error",
					errMsg,
					"error"
				);
			}
		);
	});

	// Enable Add User button once a user is selected.
	const addRelationButton = $("#wrc-add-rel-button");
	addRelationButton.prop("disabled", true);

	searchUserSelect.on("select2:select", function (e) {
		const userID = e.params.data.id;
		addRelationButton.prop("disabled", String(userID) === "-1" || !userID);
	});

	addRelationButton.on("click", function (e) {
		e.preventDefault();

		const referrerID = $(this).data("referrer-id");
		const toAddUserId = searchUserSelect.val();

		if (!toAddUserId || String(toAddUserId) === "-1") {
			return;
		}

		const addRelationAjaxButton = new AjaxButton(
			$(this),
			new AddHandler(toAddUserId, referrerID)
		);

		addRelationAjaxButton.disable();

		addRelationAjaxButton.handle(
			() => {
				window.location.reload();
			},
			(response) => {
				addRelationAjaxButton.enable();
				const errorMessage =
					response && response.data && response.data.error
						? response.data.error
						: "";
				Swal.fire(
					(config.alert && config.alert.error) || "Error",
					errorMessage,
					"error"
				);
			}
		);
	});
});
