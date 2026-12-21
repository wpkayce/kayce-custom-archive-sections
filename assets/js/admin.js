/**
 * Admin JS for Kayce Custom Archive Sections.
 *
 * 1. Location card grid — syncs is-selected class on `.kcas-location-card`.
 * 2. Button groups — syncs is-selected class on `.kcas-btn-option`.
 * 3. Location radio → show/hide: categories row, pages row, CPT row, position row.
 *    Also hides "Between posts" on locations that have no post list.
 * 3b. Position radio → show/hide the "after post number" field.
 * 4. Category search — live-filters the category list.
 * 4b. Page search — live-filters the specific-pages list.
 * 5. Category / page checkboxes — syncs is-checked class on `.kcas-cat-item`.
 * 6. Quick Edit — populates fields from hidden data-* spans.
 * 7. (v1.3.0) Device checkboxes — syncs is-checked class on `.kcas-device-option`.
 * 8. (v1.3.0) Visibility radio → show/hide roles row (roles hidden for logged-out).
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {

		// ── 1. Location card grid ─────────────────────────────────────────────
		var locationGrid = document.getElementById( 'kcas-location-options' );

		if ( locationGrid ) {
			// Sync is-selected on every card based on the hidden radio.
			function syncLocationCards() {
				var cards = locationGrid.querySelectorAll( '.kcas-location-card' );
				cards.forEach( function ( card ) {
					var radio = card.querySelector( 'input[type="radio"]' );
					card.classList.toggle( 'is-selected', !! ( radio && radio.checked ) );
				} );
			}

			// Allow clicking anywhere on the card — toggle the radio + reselect.
			locationGrid.querySelectorAll( '.kcas-location-card' ).forEach( function ( card ) {
				card.addEventListener( 'click', function () {
					var radio = card.querySelector( 'input[type="radio"]' );
					if ( radio ) {
						radio.checked = true;
						// Dispatch change so the categories-row listener fires.
						radio.dispatchEvent( new Event( 'change', { bubbles: true } ) );
					}
					syncLocationCards();
				} );
			} );

			syncLocationCards();
		}

		// ── 2. Segmented button groups (Position + Visibility) ────────────────
		document.querySelectorAll( '.kcas-btn-group' ).forEach( function ( group ) {
			function syncBtnGroup() {
				group.querySelectorAll( '.kcas-btn-option' ).forEach( function ( btn ) {
					var radio = btn.querySelector( 'input[type="radio"]' );
					btn.classList.toggle( 'is-selected', !! ( radio && radio.checked ) );
				} );
			}

			group.querySelectorAll( '.kcas-btn-option' ).forEach( function ( btn ) {
				btn.addEventListener( 'click', function () {
					var radio = btn.querySelector( 'input[type="radio"]' );
					if ( radio ) {
						radio.checked = true;
						// Clicking the label does not fire change on the radio,
						// so dispatch it for the dependent-field listeners.
						radio.dispatchEvent( new Event( 'change', { bubbles: true } ) );
					}
					syncBtnGroup();
				} );
			} );

			syncBtnGroup();
		} );

		// ── 3b. Position radio → the "after post number" field ────────────────
		var betweenRow = document.getElementById( 'kcas-between-row' );

		function syncBetweenRow() {
			if ( ! betweenRow ) {
				return;
			}
			var checked = document.querySelector( 'input[name="kcas_position"]:checked' );
			betweenRow.style.display =
				( checked && checked.value === 'between' ) ? '' : 'none';
		}

		document.querySelectorAll( 'input[name="kcas_position"]' ).forEach( function ( radio ) {
			radio.addEventListener( 'change', syncBetweenRow );
		} );

		syncBetweenRow();

		// ── 3. Location radio → show/hide dependent sections ────────────────
		var categoriesRow = document.getElementById( 'kcas-categories-row' );
		var pagesRow      = document.getElementById( 'kcas-pages-row' );
		var cptRow        = document.getElementById( 'kcas-cpt-row' );
		var taxonomyRow   = document.getElementById( 'kcas-taxonomy-row' );
		var termsRow      = document.getElementById( 'kcas-terms-row' );
		var positionRow   = document.getElementById( 'kcas-position-row' );
		// The .kcas-divider immediately before the Position section.
		var positionDivider = positionRow ? positionRow.previousElementSibling : null;

		function syncLocationDependents() {
			if ( ! locationGrid ) {
				return;
			}
			var selected    = locationGrid.querySelector( 'input[name="kcas_location"]:checked' );
			var value       = selected ? selected.value : '';
			var hasLocation = value !== '';

			// Categories row — only when Specific Categories is chosen.
			if ( categoriesRow ) {
				categoriesRow.style.display = ( value === 'specific_categories' ) ? '' : 'none';
			}

			// Pages row — only when Specific Pages is chosen.
			if ( pagesRow ) {
				pagesRow.style.display = ( value === 'specific_pages' ) ? '' : 'none';
			}

			// CPT row — when CPT Archives or CPT Singles is chosen.
			if ( cptRow ) {
				cptRow.style.display = ( value === 'cpt_archives' || value === 'cpt_singles' ) ? '' : 'none';
			}

			// Taxonomy row — both taxonomy locations need to pick a taxonomy.
			if ( taxonomyRow ) {
				taxonomyRow.style.display =
					( value === 'taxonomy_archives' || value === 'specific_terms' ) ? '' : 'none';
			}

			// Terms row — only when Specific Terms is chosen.
			if ( termsRow ) {
				termsRow.style.display = ( value === 'specific_terms' ) ? '' : 'none';
			}

			// Position row (and its preceding divider) — hidden when Disabled.
			if ( positionRow ) {
				positionRow.style.display = hasLocation ? '' : 'none';
			}
			if ( positionDivider && positionDivider.classList.contains( 'kcas-divider' ) ) {
				positionDivider.style.display = hasLocation ? '' : 'none';
			}

			// "Between posts" only means something where a list of posts is
			// rendered. On a single post or a page there is nothing to sit
			// between, so the option is hidden and a section already set to it
			// falls back to "Before posts".
			var betweenBtn = document.querySelector(
				'.kcas-btn-option input[name="kcas_position"][value="between"]'
			);

			if ( betweenBtn ) {
				var listLocations = [
					'blog_index',
					'category_archives',
					'specific_categories',
					'tag_archives',
					'author_archives',
					'search_results',
					'date_archives',
					'cpt_archives',
					'taxonomy_archives',
					'specific_terms',
					'shop_page'
				];
				var hasList = listLocations.indexOf( value ) !== -1;
				var label   = betweenBtn.closest( '.kcas-btn-option' );

				if ( label ) {
					label.style.display = hasList ? '' : 'none';
				}

				if ( ! hasList && betweenBtn.checked ) {
					var fallback = document.querySelector(
						'input[name="kcas_position"][value="before"]'
					);
					if ( fallback ) {
						fallback.checked = true;
						fallback.dispatchEvent( new Event( 'change', { bubbles: true } ) );
					}
				}

				var group = label ? label.parentElement : null;
				if ( group && group.classList.contains( 'kcas-btn-group' ) ) {
					group.classList.toggle( 'kcas-btn-group--4', hasList );
					group.classList.toggle( 'kcas-btn-group--3', ! hasList );
				}
			}

			syncBetweenRow();
		}

		if ( locationGrid ) {
			locationGrid.addEventListener( 'change', syncLocationDependents );
			syncLocationDependents();
		}

		// ── 4. Category search filter ─────────────────────────────────────────
		var catSearch = document.getElementById( 'kcas-cat-search' );
		if ( catSearch ) {
			catSearch.addEventListener( 'input', function () {
				var term  = this.value.toLowerCase().trim();
				var items = document.querySelectorAll( '#kcas-categories-row .kcas-cat-item' );
				items.forEach( function ( item ) {
					var name = item.querySelector( '.kcas-cat-name' );
					var text = name ? name.textContent.toLowerCase() : item.textContent.toLowerCase();
					item.style.display = ( ! term || text.indexOf( term ) !== -1 ) ? '' : 'none';
				} );
			} );
		}

		// ── 4a2. (v2.2.0) Taxonomy select → show that taxonomy's term list ────
		// All term lists are rendered up front and hidden, so switching
		// taxonomy costs no request. Checkboxes in hidden lists are still
		// submitted, which is why save_meta re-checks every term against the
		// saved taxonomy before storing it.
		var taxonomySelect = document.getElementById( 'kcas-taxonomy-select' );
		var pickTaxonomyHint = document.getElementById( 'kcas-terms-pick-taxonomy' );

		function syncTermLists() {
			var chosen = taxonomySelect ? taxonomySelect.value : '';
			var lists  = document.querySelectorAll( '.kcas-term-list' );

			lists.forEach( function ( list ) {
				list.style.display = ( list.getAttribute( 'data-taxonomy' ) === chosen ) ? '' : 'none';
			} );

			if ( pickTaxonomyHint ) {
				pickTaxonomyHint.style.display = chosen ? 'none' : '';
			}
		}

		if ( taxonomySelect ) {
			taxonomySelect.addEventListener( 'change', syncTermLists );
			syncTermLists();
		}

		// ── 4a3. (v2.2.0) Term search filter ──────────────────────────────────
		var termSearch = document.getElementById( 'kcas-term-search' );
		if ( termSearch ) {
			termSearch.addEventListener( 'input', function () {
				var term  = this.value.toLowerCase().trim();
				var items = document.querySelectorAll( '#kcas-terms-row .kcas-cat-item' );
				items.forEach( function ( item ) {
					var name = item.querySelector( '.kcas-cat-name' );
					var text = name ? name.textContent.toLowerCase() : item.textContent.toLowerCase();
					item.style.display = ( ! term || text.indexOf( term ) !== -1 ) ? '' : 'none';
				} );
			} );
		}

		// ── 4b. Page search filter ────────────────────────────────────────────
		var pageSearch = document.getElementById( 'kcas-page-search' );
		if ( pageSearch ) {
			pageSearch.addEventListener( 'input', function () {
				var term  = this.value.toLowerCase().trim();
				var items = document.querySelectorAll( '#kcas-pages-list .kcas-cat-item' );
				items.forEach( function ( item ) {
					var name = item.querySelector( '.kcas-cat-name' );
					var text = name ? name.textContent.toLowerCase() : item.textContent.toLowerCase();
					item.style.display = ( ! term || text.indexOf( term ) !== -1 ) ? '' : 'none';
				} );
			} );
		}

		// ── 5. Category / page item — sync is-checked class ──────────────────
		document.querySelectorAll( '.kcas-cat-item input[type="checkbox"]' ).forEach( function ( chk ) {
			chk.addEventListener( 'change', function () {
				var item = chk.closest( '.kcas-cat-item' );
				if ( item ) {
					item.classList.toggle( 'is-checked', chk.checked );
				}
			} );
		} );

		// ── 7. (v1.3.0) Device checkboxes — sync is-checked ──────────────────
		document.querySelectorAll( '.kcas-device-option input[type="checkbox"]' ).forEach( function ( chk ) {
			chk.addEventListener( 'change', function () {
				var item = chk.closest( '.kcas-device-option' );
				if ( item ) {
					item.classList.toggle( 'is-checked', chk.checked );
				}
			} );
		} );

		// ── 8. (v1.3.0) Visibility radio → show/hide roles row ───────────────
		var rolesRow      = document.getElementById( 'kcas-roles-row' );
		var visibilityBtns = document.querySelectorAll( 'input[name="kcas_visibility"]' );

		function syncRolesRow() {
			if ( ! rolesRow ) {
				return;
			}
			var selected = document.querySelector( 'input[name="kcas_visibility"]:checked' );
			var val = selected ? selected.value : 'all';
			// Roles only apply to logged-in users; hide the row for logged-out.
			rolesRow.style.display = ( val === 'logged_out' ) ? 'none' : '';
		}

		visibilityBtns.forEach( function ( btn ) {
			btn.addEventListener( 'change', syncRolesRow );
		} );
		syncRolesRow();

	} );

	// ── 9. (v1.4.0) Drag-drop reordering ─────────────────────────────────────
	// jQuery UI Sortable is always available in WP admin. Only initialise when
	// PHP has set isDraggable = true (default menu_order sort, no ?orderby=).
	if (
		typeof jQuery !== 'undefined' &&
		typeof kcasAdmin !== 'undefined' &&
		kcasAdmin.isDraggable
	) {
		jQuery( function ( $ ) {
			var $list = $( '#the-list' );
			if ( ! $list.length ) {
				return;
			}

			// Make the table body sortable, using the drag handle as the trigger.
			$list.sortable( {
				items:               '> tr',
				handle:              '.kcas-sort-handle',
				axis:                'y',
				cursor:              'grabbing',
				opacity:             0.75,
				placeholder:         'kcas-sort-placeholder',
				forcePlaceholderSize: true,

				start: function ( event, ui ) {
					// Lock the row width so columns don't collapse while dragging.
					ui.item.css( 'width', ui.item.width() );
					ui.item.addClass( 'kcas-dragging' );
				},

				stop: function ( event, ui ) {
					ui.item.css( 'width', '' );
					ui.item.removeClass( 'kcas-dragging' );

					// Collect post IDs in their new visual order.
					var order = [];
					$list.find( '> tr[id]' ).each( function () {
						var id = this.id.replace( 'post-', '' );
						if ( id && /^\d+$/.test( id ) ) {
							order.push( id );
						}
					} );

					if ( ! order.length ) {
						return;
					}

					// Persist the new order via AJAX.
					$.post(
						kcasAdmin.ajaxUrl,
						{
							action: 'kcas_reorder_sections',
							nonce:  kcasAdmin.reorderNonce,
							order:  order,
						},
						function ( response ) {
							if ( response && ! response.success ) {
								// eslint-disable-next-line no-console
								console.error( '[KCAS]', kcasAdmin.reorderError );
							}
						}
					);
				},
			} );

			// Reveal handles now that sortable is live.
			$list.addClass( 'kcas-sortable-active' );
		} );
	}

	// ── 6. Quick Edit — populate fields from hidden data-* spans ─────────────
	// Hooks into WordPress's built-in inlineEditPost.edit function.
	if ( typeof inlineEditPost !== 'undefined' ) {
		var wpInlineEdit = inlineEditPost.edit;

		inlineEditPost.edit = function ( id ) {
			// Call the original WordPress inline-edit function first.
			wpInlineEdit.apply( this, arguments );

			var postId = ( typeof id === 'object' ) ? this.getId( id ) : id;
			var row    = document.getElementById( 'post-' + postId );
			if ( ! row ) {
				return;
			}

			// Read values from the hidden span output in render_list_column().
			var dataSpan = row.querySelector( '.kcas-qe-data' );
			if ( ! dataSpan ) {
				return;
			}

			var active     = dataSpan.getAttribute( 'data-active' );
			var position   = dataSpan.getAttribute( 'data-position' );
			var visibility = dataSpan.getAttribute( 'data-visibility' );
			var afterPost  = dataSpan.getAttribute( 'data-after-post' );

			var editRow = document.getElementById( 'edit-' + postId );
			if ( ! editRow ) {
				return;
			}

			// Active checkbox.
			var activeChk = editRow.querySelector( 'input[name="kcas_active"]' );
			if ( activeChk ) {
				activeChk.checked = ( active === '1' );
			}

			// Position select.
			var positionSel = editRow.querySelector( 'select[name="kcas_position"]' );
			if ( positionSel ) {
				positionSel.value = position || 'before';
			}

			// Visibility select.
			var visibilitySel = editRow.querySelector( 'select[name="kcas_visibility"]' );
			if ( visibilitySel ) {
				visibilitySel.value = visibility || 'all';
			}

			// "After post" number, shown only while the position is "between".
			var afterPostInput = editRow.querySelector( 'input[name="kcas_after_post"]' );
			var afterPostLabel = editRow.querySelector( '.kcas-qe-after-post' );

			function syncQuickEditAfterPost() {
				if ( ! afterPostLabel || ! positionSel ) {
					return;
				}
				afterPostLabel.style.display =
					( positionSel.value === 'between' ) ? '' : 'none';
			}

			if ( afterPostInput ) {
				afterPostInput.value = afterPost || '3';
			}

			if ( positionSel ) {
				positionSel.addEventListener( 'change', syncQuickEditAfterPost );
			}

			syncQuickEditAfterPost();
		};
	}

}() );
