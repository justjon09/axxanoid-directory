/**
 * Axxanoid Directory - Public JavaScript
 */
(function ($) {
	'use strict';
	$(function () {
		// Handle Hover Effects for the Leaf Rating
		$('.axx-rate-action svg').on('mouseenter', function() {
			var $this = $(this);
			var index = $this.index();
			var $container = $this.closest('.axx-rate-action');

			// Fill all leaves up to the hovered one
			$container.find('svg').each(function(i) {
				if (i <= index) {
					$(this).css({ 'fill': '#10b981', 'stroke': '#10b981' });
				} else {
					$(this).css({ 'fill': 'none', 'stroke': '#10b981' });
				}
			});

		}).on('mouseleave', function() {
			// Reset all leaves to empty when mouse leaves the container
			var $container = $(this).closest('.axx-rate-action');
			$container.find('svg').css({ 'fill': 'none', 'stroke': '#10b981' });
		});

		// Handle the Click (Vote Submission)
		$('.axx-rate-action svg').on('click', function() {
			var $this = $(this);
			var rating = $this.index() + 1; // Index is 0-4, rating is 1-5
			var $container = $this.closest('.axx-rate-action');
			var postId = $container.data('post-id');

			// Prevent multiple votes
			if ($container.hasClass('voted')) return;
			$container.addClass('voted').css('opacity', '0.5');

			$.ajax({
				url: axxDirAjax.ajax_url,
				type: 'POST',
				data: {
					action: 'axx_submit_rating',
					nonce: axxDirAjax.nonce,
					post_id: postId,
					rating: rating
				},
				success: function(response) {
					if (response.success) {
						// Update the UI to say "Thanks for rating!"
						var $promptText = $container.siblings('span');
						$promptText.text(response.data.message).css('color', '#10b981');

						// Keep the selected leaves filled
						$container.off('mouseenter mouseleave');
						$container.find('svg').each(function(i) {
							if (i < rating) {
								$(this).css({ 'fill': '#10b981', 'stroke': '#10b981' });
							} else {
								$(this).css({ 'fill': 'none', 'stroke': '#10b981' });
							}
						});
					} else {
						alert('Error submitting rating. Please try again.');
						$container.removeClass('voted').css('opacity', '1');
					}
				},
				error: function() {
					alert('Server error. Please try again.');
					$container.removeClass('voted').css('opacity', '1');
				}
			});
		});

		// Handle Filtering & Search
		var filterTimeout;
		var currentPage = 1;

		function fetchFilteredDirectory(isLoadMore = false) {
			var searchTerm = $('#axx-search-input').val();
			var stateValue = $('#axx-state-filter').val();
			var cityValue  = $('#axx-city-filter').val();
			// If a city is selected, query by city. Otherwise, fallback to the broader state query.
			var location = cityValue ? cityValue : stateValue;
			var category   = $('#axx-category-filter').val();
			var $grid      = $('#axx-directory-results');
			var $loadBtn   = $('#axx-load-more');

			if ( ! isLoadMore ) {
				currentPage = 1;
				// Fade out the grid slightly while loading
				$grid.css('opacity', '0.5');
			} else {
				currentPage++;
				$loadBtn.text('Loading...').prop('disabled', true);
			}

			$.ajax({
				url: axxDirAjax.ajax_url,
				type: 'POST',
				data: {
					action: 'axx_filter_directory',
					nonce: axxDirAjax.nonce,
					search: searchTerm,
					location: location,
					category: category,
					page: currentPage
				},
				success: function(response) {
					if (response.success) {
						if ( ! isLoadMore ) {
							$grid.html(response.data.html).css('opacity', '1');
						} else {
							$grid.append(response.data.html);
							$loadBtn.text('Load More Listings').prop('disabled', false);
						}

						// Toggle Load More button based on remaining pages
						if ( response.data.has_more ) {
							$('#axx-load-more-wrapper').show();
						} else {
							$('#axx-load-more-wrapper').hide();
						}
					} else {
						$grid.css('opacity', '1');
						$loadBtn.text('Load More Listings').prop('disabled', false);
					}
				},
				error: function() {
					$grid.css('opacity', '1');
					$('#axx-load-more-wrapper').hide();
				}
			});
		}

		// Handle State -> City Dropdown Logic
		$('#axx-state-filter').on('change', function() {
			var selectedState = $(this).val();
			var $citySelect = $('#axx-city-filter');
			
			// Reset City Dropdown
			$citySelect.empty();
			
			if (selectedState && typeof axxLocationMap !== 'undefined' && axxLocationMap[selectedState]) {
				var cities = axxLocationMap[selectedState];
				$citySelect.append('<option value="">All Cities in State</option>');
				
				// Sort cities alphabetically
				cities.sort(function(a, b) {
					return a.name.localeCompare(b.name);
				});
				
				$.each(cities, function(index, city) {
					$citySelect.append('<option value="' + city.slug + '">' + city.name + '</option>');
				});
				$citySelect.prop('disabled', false);
			} else {
				$citySelect.append('<option value="">Select State First...</option>');
				$citySelect.prop('disabled', true);
			}
			
			// Fetch results after changing state
			fetchFilteredDirectory();
		});

		// Trigger fetch on City or Category dropdown change
		$('#axx-city-filter, #axx-category-filter').on('change', function() {
			fetchFilteredDirectory();
		});

		// Trigger fetch on text input (with Debounce to prevent spamming the server)
		$('#axx-search-input').on('input', function() {
			clearTimeout(filterTimeout);
			filterTimeout = setTimeout(function() {
				fetchFilteredDirectory();
			}, 400); // Wait 400ms after they stop typing to fire the request
		});

		// Trigger Load More Click
		$('#axx-load-more').on('click', function(e) {
			e.preventDefault();
			fetchFilteredDirectory(true);
		});

		// Ensure dynamically loaded cards can still receive leaf hover/clicks
		// Use event delegation on the grid container for this.
		$('#axx-directory-results').on('mouseenter', '.axx-rate-action svg', function() {
			var index = $(this).index();
			$(this).closest('.axx-rate-action').find('svg').each(function(i) {
				if (i <= index) { $(this).css({ 'fill': '#10b981', 'stroke': '#10b981' }); } 
				else { $(this).css({ 'fill': 'none', 'stroke': '#10b981' }); }
			});
		}).on('mouseleave', '.axx-rate-action', function() {
			if (!$(this).hasClass('voted')) {
				$(this).find('svg').css({ 'fill': 'none', 'stroke': '#10b981' });
			}
		});

		// Analytics Tracking
		var $singleArticle = $('.axx-dir-single-article');
		if ($singleArticle.length) {
			var trackPostId = $singleArticle.attr('id').replace('post-', '');
			
			// Track Page View (Fires once on load)
			$.post(axxDirAjax.ajax_url, {
				action: 'axx_track_interaction',
				nonce: axxDirAjax.nonce,
				post_id: trackPostId,
				type: 'view'
			});

			// Track Outbound Click
			$('.axx-dir-website a').on('click', function() {
				// We don't prevent default, we just fire the tracker and let them leave
				$.post(axxDirAjax.ajax_url, {
					action: 'axx_track_interaction',
					nonce: axxDirAjax.nonce,
					post_id: trackPostId,
					type: 'click'
				});
			});
		}

		// --- Claim Banner Session Storage ---
		$('.axx-claim-btn').on('click', function(e) {
			e.preventDefault(); // Stop the immediate redirect
			var $btn = $(this);
			var listingId = $btn.data('listing-id');
			var targetUrl = $btn.attr('href');
			var params = new URLSearchParams(document.location.search);
			var token = params.get("axx_ft");

			// Visual feedback so the user knows it's working
			$btn.text('Preparing...').css('opacity', '0.8');

			$.post(axxDirAjax.ajax_url, {
				action: 'axx_set_claim_session',
				nonce: axxDirAjax.nonce,
				listing_id: listingId,
				token: token
			}).done(function(response) {
				console.log("Claim AJAX Response: ", response);
				if (response.success) {
					// Session is set! Teleport them to the landing page.
					console.log("Claim Success! Redirecting to: ", targetUrl);
					window.location.href = targetUrl;
				} else {
					alert('Error starting the claim process. Please try again.');
					$btn.text('Claim & Upgrade').css('opacity', '1');
				}
			}).fail(function() {
				alert('Server error. Please try again.');
				$btn.text('Claim & Upgrade').css('opacity', '1');
			});
		});

		// show free trail
		var $trialWrap = $('.axx-trial-wrap');
		if ($trialWrap.length) {

			// how about not cookies 
			// Check the cookie we set in the AJAX handler
			if (document.cookie.indexOf('axx_trial_ui=1') !== -1) {
				$trialWrap.css('display', 'flex');
			}
		}

		// show free trail based on secure server session
		var $trialWrap = $('.axx-trial-wrap');
		if ($trialWrap.length) {
			if (axxDirAjax.trial_unlocked) {
				$trialWrap.css('display', 'flex');
			}
		}

		// Show Locked-In Renewal Pricing based on verified server session
		var $lockedWrap = $('.axx-locked-in-wrap');
		if ($lockedWrap.length && axxDirAjax.locked_in_active) {
			//Unhide the locked in Pricing block
			$lockedWrap.css('display', 'flex');
			
			// Inject specific renewal price and term into the HTML
			$lockedWrap.find('.axx-locked-price-display').text('$' + axxDirAjax.locked_price);
			$lockedWrap.find('.axx-locked-term-display').text(axxDirAjax.locked_term);
			
			// Update the button to use specific locked-in Woo Product ID
			var $checkoutBtn = $lockedWrap.find('.saas-checkout-push a');
			var baseUrl = window.location.origin + '/checkout/';
			$checkoutBtn.attr('href', baseUrl + '?add-to-cart=' + axxDirAjax.locked_product_id);
		}

		// --- SaaS Cart Push ---
		$('.saas-checkout-push a').on('click', function(e) {
			e.preventDefault(); // Stop the immediate redirect
			var $btn = $(this);
			var targetUrl = $btn.attr('href');
			var urlObject = new URL(targetUrl);
			var baseUrl = urlObject.origin + urlObject.pathname;
			var productid = urlObject.searchParams.get('add-to-cart');

			console.log("--- DEBUG START ---");
			console.log("Target URL: ", targetUrl);
			console.log("Extracted Product ID: ", productid);

			// Visual feedback so the user knows it's working
			$btn.text('Preparing...').css('opacity', '0.8');

			// Ping the server to empty the cart
			$.post(axxDirAjax.ajax_url, {
				action: 'axx_empty_cart_for_saas',
				nonce: axxDirAjax.nonce,
				product_id: productid
			}).done(function(response) {
				console.log("Cart AJAX Response: ", response);
				if (response.success) {
					console.log("Cart Success! Redirecting to clean URL: ", baseUrl);
					window.location.href = baseUrl;
				} else {
					console.warn("Cart Failed! Redirecting to dirty URL: ", targetUrl);
					console.warn("Should redirect to DIRTY URL: ", targetUrl);
					window.location.href = targetUrl;
				}
			}).fail(function(jqXHR, textStatus, errorThrown) {
				console.error("❌ AJAX Hard Crash. Status: ", textStatus, " Error: ", errorThrown);
				window.location.href = targetUrl;
			});
		});

		// --- Frontend Business Submission Form Display ---
		$('.axx-dir-add-toggle').on('click', function(e) {
			e.preventDefault(); // Stop the immediate redirect
			var $form_wrapper = $('#axx-dir-submit-wrapper');
			$form_wrapper.toggle();
		});

		// --- Frontend Business Submission Form Submit ---
		$('#axx-submit-business-form').on('submit', function(e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');
			var $msg = $('#axx-submit-message');

			$btn.text('Submitting...').prop('disabled', true);
			$msg.hide().removeClass('success error');

			$.post(axxDirAjax.ajax_url, {
				action: 'axx_process_business_submission',
				nonce: axxDirAjax.nonce,
				name: $('#axx_biz_name').val(),
				address: $('#axx_biz_address').val(),
				email: $('#axx_biz_email').val(),
				phone: $('#axx_biz_phone').val(),
				website: $('#axx_biz_website').val(),
				category: $('#axx_biz_category').val(),
				desc: $('#axx_biz_desc').val()
			}).done(function(response) {
				$msg.show();
				if (response.success) {
					$msg.css({'background': '#d1fae5', 'color': '#065f46', 'border': '1px solid #34d399'}).text(response.data);
					$form[0].reset(); // Clear the form
					$btn.text('Submit for Review');
				} else {
					$msg.css({'background': '#fee2e2', 'color': '#991b1b', 'border': '1px solid #f87171'}).text(response.data);
					$btn.text('Submit for Review').prop('disabled', false);
				}
			}).fail(function() {
				$msg.show().css({'background': '#fee2e2', 'color': '#991b1b', 'border': '1px solid #f87171'}).text('Server error. Please try again.');
				$btn.text('Submit for Review').prop('disabled', false);
			});
		});

		// --- Priority Update Modal ---
		var $updateModal = $('#axx-update-modal');
		$('#axx-open-update-modal').on('click', function(e) {
			e.preventDefault();
			$updateModal.css('display', 'flex');
		});
		$('#axx-close-update-modal').on('click', function() {
			$updateModal.hide();
		});

		$('#axx-profile-update-form').on('submit', function(e) {
			e.preventDefault();
			var $form = $(this);
			var $btn = $form.find('button[type="submit"]');
			var $msg = $('#axx-update-msg');
			
			$btn.text('Verifying...').prop('disabled', true);
			$msg.hide().removeClass('success error');

			$.post(axxDirAjax.ajax_url, {
				action: 'axx_request_profile_update',
				nonce: axxDirAjax.nonce,
				post_id: $('#axx_update_post_id').val(),
				email: $('#axx_update_email').val(),
				changes: $('#axx_update_changes').val(),
				image_url: $('#axx_update_image').val()
			}).done(function(response) {
				$msg.show();
				if (response.success) {
					$msg.css({'background': '#d1fae5', 'color': '#065f46', 'border': '1px solid #34d399'}).text(response.data);
					$form[0].reset(); 
					$btn.hide(); // Hide button on success
				} else {
					$msg.css({'background': '#fee2e2', 'color': '#991b1b', 'border': '1px solid #f87171'}).text(response.data);
					$btn.text('Submit Priority Request').prop('disabled', false);
				}
			}).fail(function() {
				$msg.show().css({'background': '#fee2e2', 'color': '#991b1b', 'border': '1px solid #f87171'}).text('Server error.');
				$btn.text('Submit Priority Request').prop('disabled', false);
			});
		});
	});
})(jQuery);