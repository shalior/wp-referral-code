import Swal from "sweetalert2";

const $ = jQuery;

export default class DeleteHandler {
	constructor(userID, referrerID) {
		this.userID = userID;
		this.referrerID = referrerID;
	}

	sendRequest(successCallback, failCallback) {
		Swal.fire({
			title: WPReferralCode.alert.title,
			text: WPReferralCode.alert.text,
			icon: "warning",
			showCancelButton: true,
			confirmButtonColor: "#b32d2e",
			cancelButtonColor: "#646970",
			confirmButtonText: WPReferralCode.alert.confirmText,
			cancelButtonText: WPReferralCode.alert.cancelText,
		}).then((result) => {
			if (result.isConfirmed) {
				$.post(ajaxurl, this.getData(), (response) => {
					if (response.success) {
						successCallback(response);
						this.onSuccess();
					} else {
						failCallback(response);
					}
				}).fail((err) => {
					failCallback(err);
				});
			} else {
				failCallback({ event: "canceled" });
			}
		});
	}

	getData() {
		return {
			action: "wp_referral_code_delete_user_relation",
			user_id: this.userID,
			referrer_id: this.referrerID,
			nonce: WPReferralCode.nonce,
		};
	}

	onSuccess() {
		Swal.fire({
			title: WPReferralCode.confirmedAlert.title,
			text: WPReferralCode.confirmedAlert.text,
			icon: "success",
			confirmButtonColor: "#2271b1",
		});
	}
}
