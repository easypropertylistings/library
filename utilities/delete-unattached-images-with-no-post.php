<?php
/**
 * Delete recently uploaded unattached images in batches.
 *
 * Examples:
 *
 * Stats only:
 * https://example.com/?cleanup_orphaned_media=1&mode=stats
 *
 * Stats for last 30 days:
 * https://example.com/?cleanup_orphaned_media=1&mode=stats&days=30
 *
 * Delete up to 100 images uploaded in last 7 days:
 * https://example.com/?cleanup_orphaned_media=1
 *
 * Delete up to 250 images uploaded in last 30 days:
 * https://example.com/?cleanup_orphaned_media=1&days=30&batch=250
 */


add_action( 'init', 'ct_cleanup_orphaned_media' );

function ct_cleanup_orphaned_media() {
	if ( ! isset( $_GET['cleanup_orphaned_media'] ) ) {
		return;
	}

	if ( ! is_user_logged_in() || ! current_user_can( 'delete_others_posts' ) ) {
		wp_die(
			'You are not allowed to perform this operation.',
			'Unauthorized',
			array( 'response' => 403 )
		);
	}

	global $wpdb;

	$days = isset( $_GET['days'] )
		? absint( $_GET['days'] )
		: 7;

	$batch = isset( $_GET['batch'] )
		? absint( $_GET['batch'] )
		: 100;

	$mode = isset( $_GET['mode'] )
		? sanitize_key( wp_unslash( $_GET['mode'] ) )
		: 'delete';

	$days  = max( 1, min( $days, 3650 ) );
	$batch = max( 1, min( $batch, 1000 ) );

	/*
	 * Find image attachments:
	 *
	 * - with a parent ID
	 * - whose parent post no longer exists
	 * - uploaded within the last X days
	 */
	$where_sql = $wpdb->prepare(
		"
		FROM {$wpdb->posts} AS attachment
		LEFT JOIN {$wpdb->posts} AS parent
			ON parent.ID = attachment.post_parent
		WHERE attachment.post_type = 'attachment'
			AND attachment.post_mime_type LIKE 'image/%%'
			AND attachment.post_parent != 0
			AND parent.ID IS NULL
			AND attachment.post_date >= DATE_SUB(NOW(), INTERVAL %d DAY)
		",
		$days
	);

	$total = (int) $wpdb->get_var(
		"SELECT COUNT(attachment.ID) {$where_sql}"
	);

	/*
	 * Stats only.
	 */
	if ( 'stats' === $mode ) {
		ct_orphaned_media_response(
			array(
				'mode'            => 'stats',
				'days'            => $days,
				'batch_size'      => $batch,
				'total_to_delete' => $total,
			)
		);
	}

	/*
	 * Get one batch of orphaned attachments.
	 */
	$attachment_ids = $wpdb->get_col(
		$wpdb->prepare(
			"
			SELECT attachment.ID
			{$where_sql}
			ORDER BY attachment.ID ASC
			LIMIT %d
			",
			$batch
		)
	);

	$deleted    = 0;
	$failed_ids = array();

	foreach ( $attachment_ids as $attachment_id ) {
		$attachment_id = (int) $attachment_id;

		$result = wp_delete_attachment( $attachment_id, true );

		if ( $result ) {
			$deleted++;
		} else {
			$failed_ids[] = $attachment_id;
		}
	}

	/*
	 * Count remaining after deletion.
	 */
	$remaining = (int) $wpdb->get_var(
		"SELECT COUNT(attachment.ID) {$where_sql}"
	);

	ct_orphaned_media_response(
		array(
			'mode'         => 'delete',
			'days'         => $days,
			'batch_size'   => $batch,
			'total_before' => $total,
			'attempted'    => count( $attachment_ids ),
			'deleted'      => $deleted,
			'failed'       => count( $failed_ids ),
			'failed_ids'   => $failed_ids,
			'remaining'    => $remaining,
			'complete'     => 0 === $remaining,
		)
	);
}


function ct_orphaned_media_response( array $data ) {
	nocache_headers();

	header( 'Content-Type: application/json; charset=' . get_option( 'blog_charset' ) );

	echo wp_json_encode(
		$data,
		JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
	);

	exit;
}
