(function ($) {
	'use strict';

	var alexState =
		window.prowpsiteWestAlex && prowpsiteWestAlex.alexState
			? prowpsiteWestAlex.alexState
			: 'EGALX';

	function toggleDistrict($state, $districtRow) {
		if (!$state.length || !$districtRow.length) {
			return;
		}
		var show = $state.val() === alexState;
		$districtRow.toggle(show);
		$districtRow.find(':input').prop('disabled', !show);
	}

	function refresh() {
		toggleDistrict(
			$('#billing_state'),
			$('#billing_district_field').closest('.form-row')
		);
		toggleDistrict(
			$('#shipping_state'),
			$('#shipping_district_field').closest('.form-row')
		);
	}

	$(function () {
		refresh();

		$(document.body).on(
			'change',
			'#billing_state, #shipping_state, #ship-to-different-address-checkbox',
			function () {
				refresh();
				$(document.body).trigger('update_checkout');
			}
		);

		$(document.body).on(
			'change',
			'#billing_district, #shipping_district',
			function () {
				$(document.body).trigger('update_checkout');
			}
		);

		$(document.body).on('updated_checkout', refresh);
	});
})(jQuery);
