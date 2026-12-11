<?php
/**
 * Database cleanup tools.
 *
 * @package ExpertsGrowSpeedBoost
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes clutter using core functions. Runs only when an administrator
 * clicks a button, in batches of 500 items.
 */
class EGSB_Cleaner {

	const BATCH = 500;

	/**
	 * Register the form handler.
	 */
	public function __construct() {
		add_action( 'admin_post_egsb_clean', array( $this, 'handle' ) );
	}

	/**
	 * Task definitions: label and description.
	 *
	 * @return array
	 */
	public static function tasks() {
		return array(
			'revisions'      => array(
				'label' => __( 'Post revisions', 'experts-grow-speed-boost' ),
				'desc'  => __( 'Old saved versions of posts and pages. The current version is not touched.', 'experts-grow-speed-boost' ),
			),
			'auto_drafts'    => array(
				'label' => __( 'Auto drafts', 'experts-grow-speed-boost' ),
				'desc'  => __( 'Empty drafts WordPress created automatically, older than 7 days.', 'experts-grow-speed-boost' ),
			),
			'trashed_posts'  => array(
				'label' => __( 'Trashed posts and pages', 'experts-grow-speed-boost' ),
				'desc'  => __( 'Items in the trash. They are deleted permanently.', 'experts-grow-speed-boost' ),
			),
			'spam_comments'  => array(
				'label' => __( 'Spam comments', 'experts-grow-speed-boost' ),
				'desc'  => __( 'Comments marked as spam. They are deleted permanently.', 'experts-grow-speed-boost' ),
			),
			'trash_comments' => array(
				'label' => __( 'Trashed comments', 'experts-grow-speed-boost' ),
				'desc'  => __( 'Comments in the trash. They are deleted permanently.', 'experts-grow-speed-boost' ),
			),
			'transients'     => array(
				'label' => __( 'Expired transients', 'experts-grow-speed-boost' ),
				'desc'  => __( 'Cached values that have already expired.', 'experts-grow-speed-boost' ),
			),
		);
	}

	/**
	 * Count items for a task.
	 *
	 * @param string $task Task key.
	 * @return int|null Null when the count is not available.
	 */
	public static function count( $task ) {
		switch ( $task ) {
			case 'revisions':
				return self::count_posts( array( 'post_type' => 'revision', 'post_status' => 'inherit' ) );
			case 'auto_drafts':
				return self::count_posts(
					array(
						'post_type'   => 'any',
						'post_status' => 'auto-draft',
						'date_query'  => array( array( 'before' => '1 week ago' ) ),
					)
				);
			case 'trashed_posts':
				return self::count_posts( array( 'post_type' => 'any', 'post_status' => 'trash' ) );
			case 'spam_comments':
				return (int) get_comments( array( 'status' => 'spam', 'count' => true ) );
			case 'trash_comments':
				return (int) get_comments( array( 'status' => 'trash', 'count' => true ) );
			default:
				return null;
		}
	}

	/**
	 * Count posts with a query.
	 *
	 * @param array $args WP_Query args.
	 * @return int
	 */
	private static function count_posts( $args ) {
		$args  = array_merge(
			array(
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			),
			$args
		);
		$query = new WP_Query( $args );
		return (int) $query->found_posts;
	}

	/**
	 * Handle a cleanup request.
	 */
	public function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'experts-grow-speed-boost' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'egsb_clean' );

		$task  = isset( $_POST['task'] ) ? sanitize_key( wp_unslash( $_POST['task'] ) ) : '';
		$tasks = self::tasks();
		$done  = 0;

		if ( isset( $tasks[ $task ] ) ) {
			$done = $this->run( $task );
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'         => 'egsb',
					'tab'          => 'cleanup',
					'egsb_cleaned' => $task,
					'egsb_count'   => (int) $done,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Run one task.
	 *
	 * @param string $task Task key.
	 * @return int Items removed.
	 */
	private function run( $task ) {
		$done = 0;

		switch ( $task ) {
			case 'revisions':
				$ids = get_posts(
					array(
						'post_type'      => 'revision',
						'post_status'    => 'inherit',
						'posts_per_page' => self::BATCH,
						'fields'         => 'ids',
						'orderby'        => 'ID',
						'order'          => 'ASC',
					)
				);
				foreach ( $ids as $id ) {
					if ( wp_delete_post_revision( $id ) ) {
						++$done;
					}
				}
				break;

			case 'auto_drafts':
			case 'trashed_posts':
				$args = array(
					'post_type'      => 'any',
					'post_status'    => 'auto_drafts' === $task ? 'auto-draft' : 'trash',
					'posts_per_page' => self::BATCH,
					'fields'         => 'ids',
				);
				if ( 'auto_drafts' === $task ) {
					$args['date_query'] = array( array( 'before' => '1 week ago' ) );
				}
				foreach ( get_posts( $args ) as $id ) {
					if ( wp_delete_post( $id, true ) ) {
						++$done;
					}
				}
				break;

			case 'spam_comments':
			case 'trash_comments':
				$ids = get_comments(
					array(
						'status' => 'spam_comments' === $task ? 'spam' : 'trash',
						'number' => self::BATCH,
						'fields' => 'ids',
					)
				);
				foreach ( $ids as $id ) {
					if ( wp_delete_comment( $id, true ) ) {
						++$done;
					}
				}
				break;

			case 'transients':
				delete_expired_transients( true );
				$done = 1;
				break;
		}

		return $done;
	}
}
