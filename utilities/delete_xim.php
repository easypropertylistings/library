<?php
/**
 * Count, then delete, WP All Import xim_*.tmp junk files in the folder this script sits in (wp-content/uploads).
 *
 * Why they pile up and how to stop it: https://codex.easypropertylistings.com.au/article/591-wp-all-import-temp-file-creation-bug
 * For sites with no terminal (SSH) access, where FTP can only list about 10,000 files at a time.
 *
 * 1. Set $secret below to your own long random key.
 * 2. Upload this file to wp-content/uploads/ and open it in a browser:
 *   Count:  https://SITE/wp-content/uploads/delete_xim.php?key=YOUR-KEY
 *   Delete: https://SITE/wp-content/uploads/delete_xim.php?key=YOUR-KEY&delete=1
 *
 * Deletes in batches (20 seconds a run) so the host doesn't time out: keep reloading the delete URL until it says 0 left.
 * Only touches files named xim_*.tmp directly in this folder (no subfolders, nothing else).
 * DELETE THIS SCRIPT FROM THE SERVER WHEN YOU'RE DONE.
 */

$secret = 'CHANGE-ME'; // set your own long random key before uploading.

if ( 'CHANGE-ME' === $secret ) {
	exit( "Set \$secret at the top of this file to your own long random key first.\n" );
}

if ( ! isset( $_GET['key'] ) || ! hash_equals( $secret, (string) $_GET['key'] ) ) {
	http_response_code( 404 );
	exit;
}

header( 'Content-Type: text/plain; charset=utf-8' );
header( 'X-Robots-Tag: noindex' );
@set_time_limit( 60 );

$dir      = __DIR__;
$delete   = ! empty( $_GET['delete'] );
$started  = microtime( true );
$budget   = 20; // seconds per run.
$found    = 0;
$deleted  = 0;
$failed   = 0;
$bytes    = 0;
$stopped  = false;

$handle = opendir( $dir );
if ( ! $handle ) {
	exit( "Can't open $dir\n" );
}

// readdir streams the folder, so it copes with hundreds of thousands of files (glob would load them all into memory).
while ( false !== ( $name = readdir( $handle ) ) ) {
	if ( ! fnmatch( 'xim_*.tmp', $name ) ) {
		continue;
	}
	$path = $dir . '/' . $name;
	if ( ! is_file( $path ) || is_link( $path ) ) {
		continue;
	}
	++$found;

	if ( $delete ) {
		if ( microtime( true ) - $started > $budget ) {
			$stopped = true;
			continue; // keep counting what's left, stop deleting.
		}
		$size = filesize( $path );
		if ( @unlink( $path ) ) {
			++$deleted;
			$bytes += (int) $size;
		} else {
			++$failed;
		}
	}
}
closedir( $handle );

$took = round( microtime( true ) - $started, 1 );

echo "Folder: $dir\n";
if ( ! $delete ) {
	echo "xim_*.tmp files found: " . number_format( $found ) . "\n";
	echo "Nothing deleted (count only). Add &delete=1 to the URL to delete them.\n";
} else {
	$left = $found - $deleted;
	echo "Deleted this run: " . number_format( $deleted ) . ' (' . round( $bytes / 1048576, 1 ) . " MB)\n";
	echo "Failed: " . number_format( $failed ) . "\n";
	echo "Left: " . number_format( $left ) . "\n";
	echo $stopped || $left > $failed ? "Reload this page to delete the next batch.\n" : "All done. Now delete delete_xim.php from the server.\n";
}
echo "Took {$took}s\n";
