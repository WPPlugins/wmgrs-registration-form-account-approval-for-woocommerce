/**
 * WMGRs B2B Registration & Approval for WooCommerce — registration fields.
 *
 * Adds and removes custom field rows, cloning the <template> the page renders.
 */
( function () {
	'use strict';

	function init() {

		var addBtn = document.getElementById( 'wmreg-add-field' );
		var rows   = document.getElementById( 'wmreg-field-rows' );
		var tmpl   = document.getElementById( 'wmreg-field-row-template' );

		if ( ! addBtn || ! rows || ! tmpl ) {
			return;
		}

		addBtn.addEventListener( 'click', function () {
			rows.appendChild( tmpl.content.cloneNode( true ) );
		} );

		rows.addEventListener( 'click', function ( e ) {
			if ( e.target && e.target.classList.contains( 'wmreg-remove-field' ) ) {
				e.preventDefault();
				var row = e.target.closest( 'tr' );
				if ( row ) {
					row.remove();
				}
			}
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
