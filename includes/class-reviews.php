<?php
/**
 * Product Reviews & Star Ratings (native wp_comments with Verified Buyer badge).
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages PingCommerce product reviews, rating cache, moderation hooks, and spam protection.
 */
class PingC_Reviews {

	/**
	 * Hook into WordPress comment lifecycle and admin Comments table.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'transition_comment_status', array( __CLASS__, 'on_comment_status_change' ), 10, 3 );
		add_action( 'wp_insert_comment', array( __CLASS__, 'on_insert_comment' ), 10, 2 );
		add_action( 'deleted_comment', array( __CLASS__, 'on_deleted_comment' ), 10, 2 );
		add_filter( 'manage_edit-comments_columns', array( __CLASS__, 'add_comment_column' ) );
		add_action( 'manage_comments_custom_column', array( __CLASS__, 'render_comment_column' ), 10, 2 );
	}

	/**
	 * Recalculate average rating when a comment is approved, unapproved, trashed, or spammed.
	 *
	 * @param string     $new_status New status.
	 * @param string     $old_status Old status.
	 * @param WP_Comment $comment    Comment object.
	 * @return void
	 */
	public static function on_comment_status_change( $new_status, $old_status, $comment ) {
		if ( $new_status !== $old_status && $comment && 'pingc_review' === $comment->comment_type ) {
			self::recalculate_product_rating( (int) $comment->comment_post_ID );
		}
	}

	/**
	 * Recalculate rating if a review is inserted already approved.
	 *
	 * @param int        $id      Comment ID.
	 * @param WP_Comment $comment Comment object.
	 * @return void
	 */
	public static function on_insert_comment( $id, $comment ) {
		if ( $comment && 'pingc_review' === $comment->comment_type && '1' === (string) $comment->comment_approved ) {
			self::recalculate_product_rating( (int) $comment->comment_post_ID );
		}
	}

	/**
	 * Recalculate rating when a review is permanently deleted.
	 *
	 * @param int             $id      Comment ID.
	 * @param WP_Comment|null $comment Comment object.
	 * @return void
	 */
	public static function on_deleted_comment( $id, $comment = null ) {
		if ( $comment && 'pingc_review' === $comment->comment_type ) {
			$img_ids = get_comment_meta( $id, '_pingc_review_images', true );
			if ( is_array( $img_ids ) ) {
				foreach ( $img_ids as $aid ) {
					$aid = absint( $aid );
					if ( $aid > 0 && 'attachment' === get_post_type( $aid ) ) {
						wp_delete_attachment( $aid, true );
					}
				}
			}
			self::recalculate_product_rating( (int) $comment->comment_post_ID );
		}
	}

	/**
	 * Recalculate and cache average rating & count on product post meta.
	 *
	 * @param int $product_id Product post ID.
	 * @return array{avg: float, count: int}
	 */
	public static function recalculate_product_rating( $product_id ) {
		$product_id = absint( $product_id );
		if ( ! $product_id ) {
			return array(
				'avg'   => 0.0,
				'count' => 0,
			);
		}

		$comments = get_comments(
			array(
				'post_id' => $product_id,
				'type'    => 'pingc_review',
				'status'  => 'approve',
				'fields'  => 'ids',
			)
		);

		$total = 0;
		$count = 0;
		foreach ( $comments as $cid ) {
			$rating = (int) get_comment_meta( $cid, '_pingc_rating', true );
			if ( $rating >= 1 && $rating <= 5 ) {
				$total += $rating;
				++$count;
			}
		}

		$avg = $count > 0 ? round( $total / $count, 1 ) : 0.0;
		update_post_meta( $product_id, '_pingc_rating_avg', $avg );
		update_post_meta( $product_id, '_pingc_rating_count', $count );

		return array(
			'avg'   => $avg,
			'count' => $count,
		);
	}

	/**
	 * Get cached rating summary for a product.
	 *
	 * @param int $product_id Product post ID.
	 * @return array{avg: float, count: int}
	 */
	public static function get_rating_summary( $product_id ) {
		$product_id = absint( $product_id );
		$avg        = (float) get_post_meta( $product_id, '_pingc_rating_avg', true );
		$count      = (int) get_post_meta( $product_id, '_pingc_rating_count', true );
		return array(
			'avg'   => $avg,
			'count' => $count,
		);
	}

	/**
	 * Fetch approved product reviews with rating & Verified Buyer metadata.
	 *
	 * @param int $product_id Product post ID.
	 * @return array
	 */
	public static function get_approved_reviews( $product_id ) {
		$comments = get_comments(
			array(
				'post_id' => absint( $product_id ),
				'type'    => 'pingc_review',
				'status'  => 'approve',
				'orderby' => 'comment_date_gmt',
				'order'   => 'DESC',
			)
		);

		$items = array();
		foreach ( $comments as $c ) {
			$img_ids  = get_comment_meta( $c->comment_ID, '_pingc_review_images', true );
			$img_urls = array();
			if ( is_array( $img_ids ) ) {
				foreach ( $img_ids as $aid ) {
					$thumb = wp_get_attachment_image_url( absint( $aid ), 'thumbnail' );
					$full  = wp_get_attachment_image_url( absint( $aid ), 'large' );
					if ( $thumb && $full ) {
						$img_urls[] = array(
							'thumb' => $thumb,
							'full'  => $full,
						);
					}
				}
			}
			$reply_rows = get_comments(
				array(
					'parent'  => $c->comment_ID,
					'status'  => 'approve',
					'orderby' => 'comment_date_gmt',
					'order'   => 'ASC',
				)
			);
			$replies    = array();
			foreach ( $reply_rows as $r ) {
				$is_admin  = ( (int) $r->user_id > 0 && user_can( (int) $r->user_id, 'manage_options' ) );
				$replies[] = array(
					'id'       => (int) $r->comment_ID,
					'author'   => (string) $r->comment_author,
					'content'  => (string) $r->comment_content,
					'date'     => mysql2date( get_option( 'date_format' ), $r->comment_date ),
					'is_admin' => $is_admin,
				);
			}
			$items[] = array(
				'id'       => (int) $c->comment_ID,
				'author'   => (string) $c->comment_author,
				'content'  => (string) $c->comment_content,
				'date'     => mysql2date( get_option( 'date_format' ), $c->comment_date ),
				'rating'   => max( 1, min( 5, (int) get_comment_meta( $c->comment_ID, '_pingc_rating', true ) ) ),
				'verified' => ( '1' === (string) get_comment_meta( $c->comment_ID, '_pingc_verified_buyer', true ) ),
				'images'   => $img_urls,
				'replies'  => $replies,
			);
		}
		return $items;
	}

	/**
	 * Check if a phone number has a delivered order containing the given product.
	 *
	 * @param int    $product_id Product post ID.
	 * @param string $phone      Reviewer phone number.
	 * @return bool
	 */
	public static function is_verified_buyer( $product_id, $phone ) {
		global $wpdb;

		$digits = preg_replace( '/\D+/', '', (string) $phone );
		if ( strlen( $digits ) < 8 ) {
			return false;
		}
		$tail = substr( $digits, -10 );

		$orders_table = $wpdb->prefix . 'pingc_orders';
		$items_table  = $wpdb->prefix . 'pingc_order_items';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $orders_table ) ) !== $orders_table ) {
			return false;
		}

		$like = '%' . $wpdb->esc_like( $tail );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$found = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i o INNER JOIN %i i ON o.id = i.order_id WHERE i.product_id = %d AND o.status = 'delivered' AND REPLACE(REPLACE(REPLACE(o.phone, '-', ''), ' ', ''), '+', '') LIKE %s",
				$orders_table,
				$items_table,
				absint( $product_id ),
				$like
			)
		);

		return $found > 0;
	}

	/**
	 * Handle REST POST /wp-json/pingc/v1/reviews submission.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function submit_review( $request ) {
		$settings = pingc_get_settings();
		if ( empty( $settings['enable_reviews'] ) ) {
			return new WP_Error( 'pingc_reviews_disabled', __( 'Product reviews are currently disabled.', 'pingcommerce-for-whatsapp' ), array( 'status' => 403 ) );
		}

		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		// Honeypot check.
		if ( ! empty( $params['pingc_hp_website'] ) ) {
			return new WP_Error( 'pingc_spam', __( 'Spam detected.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}

		// Count ALL review submission attempts (with Retry-After header).
		$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$rate_key = 'pingc_rev_rl_' . md5( $ip );
		$hits     = (int) get_transient( $rate_key );
		if ( $hits >= 3 ) {
			$resp = new WP_REST_Response(
				array(
					'code'    => 'pingc_rate_limit',
					'message' => __( 'Too many reviews submitted. Please try again later.', 'pingcommerce-for-whatsapp' ),
				),
				429
			);
			$resp->header( 'Retry-After', '900' );
			return $resp;
		}
		set_transient( $rate_key, $hits + 1, 15 * MINUTE_IN_SECONDS );

		$product_id = isset( $params['product_id'] ) ? absint( $params['product_id'] ) : 0;
		$author     = isset( $params['author_name'] ) ? sanitize_text_field( (string) $params['author_name'] ) : '';
		$phone      = isset( $params['phone'] ) ? sanitize_text_field( (string) $params['phone'] ) : '';
		$rating     = isset( $params['rating'] ) ? absint( $params['rating'] ) : 0;
		$content    = isset( $params['comment'] ) ? sanitize_textarea_field( (string) $params['comment'] ) : '';

		if ( ! $product_id || 'pingc_product' !== get_post_type( $product_id ) || 'publish' !== get_post_status( $product_id ) ) {
			return new WP_Error( 'pingc_invalid_product', __( 'Invalid product.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}
		if ( '' === $author ) {
			return new WP_Error( 'pingc_missing_name', __( 'Please enter your name.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}
		if ( $rating < 1 || $rating > 5 ) {
			return new WP_Error( 'pingc_invalid_rating', __( 'Please select a star rating between 1 and 5.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}
		if ( strlen( $content ) < 5 ) {
			return new WP_Error( 'pingc_short_review', __( 'Please write a short review (at least 5 characters).', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}

		$verified = self::is_verified_buyer( $product_id, $phone );

		$comment_id = wp_insert_comment(
			array(
				'comment_post_ID'      => $product_id,
				'comment_author'       => $author,
				'comment_author_email' => '',
				'comment_content'      => $content,
				'comment_type'         => 'pingc_review',
				'comment_author_IP'    => $ip,
				'comment_approved'     => 0,
				'user_id'              => get_current_user_id(),
			)
		);

		if ( ! $comment_id ) {
			return new WP_Error( 'pingc_review_failed', __( 'Could not save review. Please try again.', 'pingcommerce-for-whatsapp' ), array( 'status' => 500 ) );
		}

		add_comment_meta( $comment_id, '_pingc_rating', $rating, true );
		add_comment_meta( $comment_id, '_pingc_reviewer_phone', $phone, true );
		add_comment_meta( $comment_id, '_pingc_verified_buyer', $verified ? '1' : '0', true );

		// Handle optional review photo uploads (max 3 images, JPG/PNG/WebP, 2MB each).
		$files = $request->get_file_params();
		if ( ! empty( $files['review_images'] ) && is_array( $files['review_images'] ) ) {
			$uploaded_ids = self::handle_review_uploads( $files['review_images'], $product_id );
			if ( ! empty( $uploaded_ids ) ) {
				add_comment_meta( $comment_id, '_pingc_review_images', $uploaded_ids, true );
			}
		}

		// Do NOT return 'verified' flag to unverified guest submitter (prevents phone-existence probing, P1-04).
		return rest_ensure_response(
			array(
				'success' => true,
				'message' => __( 'Thank you! Your review has been submitted and is awaiting approval.', 'pingcommerce-for-whatsapp' ),
			)
		);
	}

	/**
	 * Safely validate and store up to 3 review photos in WordPress Media Library.
	 *
	 * @param array $file_group Normalized $_FILES['review_images'] array.
	 * @param int   $product_id Parent product post ID.
	 * @return array<int> Uploaded attachment IDs.
	 */
	private static function handle_review_uploads( $file_group, $product_id ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$allowed_mimes = array(
			'jpg|jpeg' => 'image/jpeg',
			'png'      => 'image/png',
			'webp'     => 'image/webp',
		);
		$max_bytes = 2 * 1024 * 1024;
		$max_count = 3;
		$ids       = array();

		// Support both single file and multi-file array formats.
		$names = isset( $file_group['name'] ) ? (array) $file_group['name'] : array();
		$types = isset( $file_group['type'] ) ? (array) $file_group['type'] : array();
		$tmps  = isset( $file_group['tmp_name'] ) ? (array) $file_group['tmp_name'] : array();
		$errs  = isset( $file_group['error'] ) ? (array) $file_group['error'] : array();
		$sizes = isset( $file_group['size'] ) ? (array) $file_group['size'] : array();

		$count = min( count( $names ), $max_count );
		for ( $i = 0; $i < $count; $i++ ) {
			if ( empty( $names[ $i ] ) || empty( $tmps[ $i ] ) ) {
				continue;
			}
			if ( ! isset( $errs[ $i ] ) || UPLOAD_ERR_OK !== (int) $errs[ $i ] ) {
				continue;
			}
			if ( isset( $sizes[ $i ] ) && (int) $sizes[ $i ] > $max_bytes ) {
				continue;
			}

			$single = array(
				'name'     => sanitize_file_name( (string) $names[ $i ] ),
				'type'     => isset( $types[ $i ] ) ? (string) $types[ $i ] : '',
				'tmp_name' => (string) $tmps[ $i ],
				'error'    => (int) $errs[ $i ],
				'size'     => isset( $sizes[ $i ] ) ? (int) $sizes[ $i ] : 0,
			);

			$checked = wp_check_filetype_and_ext( $single['tmp_name'], $single['name'], $allowed_mimes );
			if ( empty( $checked['ext'] ) || empty( $checked['type'] ) ) {
				continue;
			}

			// Validate real image dimensions before accepting upload (P1-04).
			$img_info = @getimagesize( $single['tmp_name'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( ! is_array( $img_info ) || empty( $img_info[0] ) || empty( $img_info[1] ) || $img_info[0] > 4000 || $img_info[1] > 4000 ) {
				continue;
			}

			$move = wp_handle_upload(
				$single,
				array(
					'test_form' => false,
					'mimes'     => $allowed_mimes,
				)
			);
			if ( ! empty( $move['error'] ) || empty( $move['file'] ) ) {
				continue;
			}

			// Re-encode & cap max dimension at 1600px (strips EXIF metadata cleanly).
			$editor = wp_get_image_editor( $move['file'] );
			if ( ! is_wp_error( $editor ) ) {
				$editor->resize( 1600, 1600, false );
				$editor->save( $move['file'] );
			}

			$attachment_id = wp_insert_attachment(
				array(
					'post_mime_type' => $move['type'],
					'post_title'     => sanitize_file_name( pathinfo( $single['name'], PATHINFO_FILENAME ) ),
					'post_content'   => '',
					'post_status'    => 'inherit',
				),
				$move['file'],
				absint( $product_id )
			);

			if ( ! is_wp_error( $attachment_id ) && $attachment_id > 0 ) {
				$meta = wp_generate_attachment_metadata( $attachment_id, $move['file'] );
				if ( is_array( $meta ) ) {
					wp_update_attachment_metadata( $attachment_id, $meta );
				}
				$ids[] = (int) $attachment_id;
			}
		}

		return $ids;
	}

	/**
	 * Add Rating column to WordPress Comments screen.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public static function add_comment_column( $columns ) {
		$columns['pingc_rating'] = __( 'PingC Rating', 'pingcommerce-for-whatsapp' );
		return $columns;
	}

	/**
	 * Render Rating & Verified Buyer badge inside WordPress Comments screen.
	 *
	 * @param string $column     Column slug.
	 * @param int    $comment_id Comment ID.
	 * @return void
	 */
	public static function render_comment_column( $column, $comment_id ) {
		if ( 'pingc_rating' !== $column ) {
			return;
		}
		$comment = get_comment( $comment_id );
		if ( ! $comment || 'pingc_review' !== $comment->comment_type ) {
			echo '—';
			return;
		}
		$rating   = max( 1, min( 5, (int) get_comment_meta( $comment_id, '_pingc_rating', true ) ) );
		$verified = ( '1' === (string) get_comment_meta( $comment_id, '_pingc_verified_buyer', true ) );
		echo esc_html( str_repeat( '★', $rating ) . str_repeat( '☆', 5 - $rating ) );
		if ( $verified ) {
			echo '<br /><span style="display:inline-block;margin-top:3px;padding:1px 6px;border-radius:999px;background:#e8f7ef;color:#087d50;font-size:11px;font-weight:600;">' . esc_html__( 'Verified Buyer', 'pingcommerce-for-whatsapp' ) . '</span>';
		}
		$img_ids = get_comment_meta( $comment_id, '_pingc_review_images', true );
		if ( is_array( $img_ids ) && ! empty( $img_ids ) ) {
			echo '<div style="display:flex;gap:4px;margin-top:6px;flex-wrap:wrap;">';
			foreach ( $img_ids as $aid ) {
				$thumb = wp_get_attachment_image_url( absint( $aid ), 'thumbnail' );
				$full  = wp_get_attachment_image_url( absint( $aid ), 'large' );
				if ( $thumb && $full ) {
					echo '<a href="' . esc_url( $full ) . '" target="_blank" rel="noopener"><img src="' . esc_url( $thumb ) . '" alt="" style="width:36px;height:36px;border-radius:6px;object-fit:cover;border:1px solid #dcdcde;" /></a>';
				}
			}
			echo '</div>';
		}
	}

	/**
	 * Render stars string safely (e.g. for templates & widgets).
	 *
	 * @param float $rating Rating value (0-5).
	 * @return string
	 */
	public static function format_stars( $rating ) {
		$rounded = max( 0, min( 5, (int) round( (float) $rating ) ) );
		return str_repeat( '★', $rounded ) . str_repeat( '☆', 5 - $rounded );
	}
}
