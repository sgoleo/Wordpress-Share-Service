<?php

namespace SGOplus\File_Share;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Shortcode {

	public function __construct() {
		add_shortcode( 'sgoplus_file', array( $this, 'render_shortcode' ) );
		add_shortcode( 'sgoplus_files', array( $this, 'render_file_list' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
	}

	public function enqueue_frontend_assets() {
		wp_enqueue_style( 'sfs-public-style', SGOPLUS_SFS_URL . 'assets/sfs-public.css', array(), SGOPLUS_SFS_VERSION );
		wp_enqueue_script( 'sfs-public-script', SGOPLUS_SFS_URL . 'assets/sfs-public.js', array(), SGOPLUS_SFS_VERSION, true );
	}

	public function render_shortcode( $atts ) {
		$atts = shortcode_atts( array(
			'id' => 0,
		), $atts, 'sgoplus_file' );

		$post_id = intval( $atts['id'] );
		if ( ! $post_id ) {
			return '<p>' . esc_html__( 'Error: Invalid file ID.', 'sgoplus-file-share' ) . '</p>';
		}

		$post = get_post( $post_id );
		if ( ! $post || $post->post_type !== 'sfs_file' ) {
			return '<p>' . esc_html__( 'Error: File record not found.', 'sgoplus-file-share' ) . '</p>';
		}

		$title = get_the_title( $post_id );
		$content = $post->post_content;
		$file_url = get_post_meta( $post_id, '_sfs_file_url', true );
		$update_log = get_post_meta( $post_id, '_sfs_update_log', true );
		$thumbnail = get_the_post_thumbnail_url( $post_id, 'medium' ) ?: 'https://via.placeholder.com/150';
		
		$is_pro = is_sfs_pro_active();

		// Check Role Access (Visual Feedback)
		$allowed_roles = get_post_meta( $post_id, '_sfs_allowed_roles', true );
		$is_members_only = ( ! empty( $allowed_roles ) && is_array( $allowed_roles ) );
		$role_restricted = false;
		if ( ! empty( $allowed_roles ) && is_array( $allowed_roles ) ) {
			if ( ! is_user_logged_in() ) {
				$role_restricted = true;
			} else {
				$user = wp_get_current_user();
				$user_roles = (array) $user->roles;
				$has_access = false;
				foreach ( $allowed_roles as $role ) {
					if ( in_array( $role, $user_roles ) ) {
						$has_access = true;
						break;
					}
				}
				if ( ! $has_access && ! current_user_can( 'administrator' ) ) {
					$role_restricted = true;
				}
			}
		}

		// Check Expiry
		$expiry_date = get_post_meta( $post_id, '_sfs_expiry_date', true );
		$is_expired = false;
		if ( ! empty( $expiry_date ) ) {
			$today = gmdate( 'Y-m-d' );
			if ( $today > $expiry_date ) {
				$is_expired = true;
			}
		}

		$has_password = (bool) get_post_meta( $post_id, '_sfs_password', true );
		$btn_text = $has_password ? esc_html__( 'Download Protected', 'sgoplus-file-share' ) : esc_html__( 'Download Now', 'sgoplus-file-share' );
		$btn_class = $has_password ? 'sfs-btn-protected' : 'sfs-btn-now';

		$terms = get_the_terms( $post_id, 'sfs_category' );
		$cat_slugs = array();
		if ( $terms && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$cat_slugs[] = $term->slug;
			}
		}
		$cat_data = implode( ',', $cat_slugs );

		ob_start();
		?>
		<div class="sfs-file-card" id="sfs-card-<?php echo intval( $post_id ); ?>" data-categories="<?php echo esc_attr( $cat_data ); ?>">
			<!-- Card Header -->
			<div class="sfs-card-top-bar">
				<h3 class="sfs-card-title"><?php echo esc_html( $title ); ?></h3>
				<?php if ( ! empty( $update_log ) ) : ?>
					<button type="button" class="sfs-log-toggle" onclick="this.closest('.sfs-file-card').querySelector('.sfs-changelog-overlay').classList.toggle('active')">
						<?php esc_html_e( 'Log', 'sgoplus-file-share' ); ?>
					</button>
				<?php endif; ?>
			</div>

			<!-- Card Media -->
			<div class="sfs-card-media">
				<div class="sfs-media-inner">
					<img src="<?php echo esc_url( $thumbnail ); ?>" alt="<?php echo esc_attr( $title ); ?>">
					<?php if ( $is_members_only ) : ?>
						<div class="sfs-badge-overlay"><?php esc_html_e( 'MEMBERS', 'sgoplus-file-share' ); ?></div>
					<?php endif; ?>
					
					<!-- Changelog Overlay -->
					<?php if ( ! empty( $update_log ) ) : ?>
						<div class="sfs-changelog-overlay">
							<div class="sfs-changelog-content">
								<button type="button" class="sfs-close-log" onclick="this.closest('.sfs-changelog-overlay').classList.remove('active')">&times;</button>
								<h4><?php esc_html_e( 'Changelog', 'sgoplus-file-share' ); ?></h4>
								<pre><?php echo esc_html( $update_log ); ?></pre>
							</div>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<!-- Card Body -->
			<div class="sfs-body">
				<div class="sfs-description">
					<?php echo wp_kses_post( wp_trim_words( $content, 20 ) ); ?>
				</div>
				
				<div class="sfs-card-footer">
					<?php if ( $is_expired ) : ?>
						<div class="sfs-alert sfs-alert-error"><?php esc_html_e( 'This download link has expired.', 'sgoplus-file-share' ); ?></div>
					<?php elseif ( $role_restricted ) : ?>
						<a href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>" class="sfs-download-btn sfs-btn-lock">
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( 'Login to Access', 'sgoplus-file-share' ); ?>
						</a>
					<?php else : ?>
						<form action="" method="post" class="sfs-download-form">
							<?php wp_nonce_field( 'sfs_download_file', 'sfs_download_nonce' ); ?>
							<input type="hidden" name="sfs_id" value="<?php echo intval( $post_id ); ?>">
							<input type="hidden" name="sfs_action" value="download">
							
							<?php if ( $has_password ) : ?>
								<div class="sfs-password-row">
									<input type="password" name="sfs_password" placeholder="<?php echo esc_attr__( 'Enter Password', 'sgoplus-file-share' ); ?>" required>
								</div>
							<?php endif; ?>
							
							<button type="submit" class="sfs-download-btn <?php echo esc_attr( $btn_class ); ?>">
								<?php echo esc_html( $btn_text ); ?>
							</button>
						</form>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<?php
		return ob_get_clean();
	}
	
	public function render_file_list( $atts ) {
		$atts = shortcode_atts( array(
			'category' => '',
			'limit'    => -1,
		), $atts, 'sgoplus_files' );

		$args = array(
			'post_type'      => 'sfs_file',
			'posts_per_page' => intval( $atts['limit'] ),
			'post_status'    => 'publish',
		);

		if ( ! empty( $atts['category'] ) ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'sfs_category',
					'field'    => 'slug',
					'terms'    => $atts['category'],
				),
			);
		}

		$query = new \WP_Query( $args );
		if ( ! $query->have_posts() ) {
			return '<p>' . esc_html__( 'No files found.', 'sgoplus-file-share' ) . '</p>';
		}

		ob_start();
		?>
		<div class="sfs-file-list-container">
			<!-- Header / Filter Bar -->
			<div class="sfs-list-header">
				<input type="text" class="sfs-search-input" placeholder="<?php echo esc_attr__( 'Search files...', 'sgoplus-file-share' ); ?>" id="sfs-search-field">
				<select class="sfs-cat-select" id="sfs-cat-filter">
					<option value="all"><?php esc_html_e( 'All Categories', 'sgoplus-file-share' ); ?></option>
					<?php
					$categories = get_terms( array( 'taxonomy' => 'sfs_category', 'hide_empty' => true ) );
					foreach ( $categories as $cat ) {
						echo '<option value="' . esc_attr( $cat->slug ) . '">' . esc_html( $cat->name ) . '</option>';
					}
					?>
				</select>
				<button type="button" class="sfs-search-btn"><?php esc_html_e( 'Search', 'sgoplus-file-share' ); ?></button>
			</div>

			<div class="sfs-file-list-wrapper">
				<?php
				while ( $query->have_posts() ) {
					$query->the_post();
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					echo $this->render_shortcode( array( 'id' => get_the_ID() ) );
				}
				?>
			</div>
		</div>
		<?php
		wp_reset_postdata();

		return ob_get_clean();
	}
}
