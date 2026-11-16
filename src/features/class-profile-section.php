<?php
/**
 * Class file for Profile_Section
 *
 * @package wp-admin-bar-tools
 */

declare(strict_types=1);

namespace Alley\WP\Admin_Bar_Tools\Features;

use Alley\WP\Admin_Bar_Tools\Node_Order;
use Alley\WP\Admin_Bar_Tools\Preferences;
use Alley\WP\Admin_Bar_Tools\Seen_Nodes;
use Mantle\Support\Attributes\Action;
use Mantle\Types\Hookable_Feature;
use WP_User;

use function Alley\WP\Admin_Bar_Tools\enqueue_entry;

/**
 * An "Admin bar" section on the user's own profile screen.
 *
 * Only `show_user_profile` and `personal_options_update` are hooked, so one
 * user can't edit another's bar.
 */
final class Profile_Section extends Hookable_Feature {
	/**
	 * Nonce action and field name.
	 */
	private const string NONCE = 'wp_admin_bar_tools_save';

	/**
	 * Form field name.
	 */
	private const string FIELD = 'wp_admin_bar_tools';

	/**
	 * Enqueue the reorder controls on the profile screen only.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	#[Action( 'admin_enqueue_scripts' )]
	public function enqueue( string $hook_suffix ): void {
		if ( 'profile.php' === $hook_suffix ) {
			enqueue_entry( 'profile' );
		}
	}

	/**
	 * Render the section.
	 *
	 * @param WP_User $user Profile user.
	 */
	#[Action( 'show_user_profile' )]
	public function render( WP_User $user ): void {
		$prefs = new Preferences( $user->ID );
		$seen  = ( new Seen_Nodes( $user->ID ) )->all();

		wp_nonce_field( self::NONCE, self::NONCE );
		?>
		<h2><?php esc_html_e( 'Admin bar', 'wp-admin-bar-tools' ); ?></h2>
		<table class="form-table" role="presentation">
			<?php if ( [] === $seen ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Items', 'wp-admin-bar-tools' ); ?></th>
					<td><p class="description"><?php esc_html_e( 'Items appear here after the admin bar has shown them. Reload this page to see them.', 'wp-admin-bar-tools' ); ?></p></td>
				</tr>
			<?php else : ?>
				<?php $this->render_group( 'left', __( 'Left side', 'wp-admin-bar-tools' ), $seen, $prefs ); ?>
				<?php $this->render_group( 'right', __( 'Right side', 'wp-admin-bar-tools' ), $seen, $prefs ); ?>
			<?php endif; ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Overflow', 'wp-admin-bar-tools' ); ?></th>
				<td>
					<input type="hidden" name="<?php echo esc_attr( self::FIELD ); ?>[overflow]" value="0" />
					<label>
						<input type="checkbox" name="<?php echo esc_attr( self::FIELD ); ?>[overflow]" value="1" <?php checked( $prefs->overflow_enabled() ); ?> />
						<?php esc_html_e( 'Collapse items that don\'t fit into a "More" menu', 'wp-admin-bar-tools' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Reset', 'wp-admin-bar-tools' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( self::FIELD ); ?>[reset]" value="1" />
						<?php esc_html_e( 'Restore the default order and show all items', 'wp-admin-bar-tools' ); ?>
					</label>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Render one group's sortable list.
	 *
	 * @param string                                                        $group Group name, 'left' or 'right'.
	 * @param string                                                        $title Row heading.
	 * @param array<string, array{group: string, label: string, seen: int}> $seen Recorded items.
	 * @param Preferences                                                   $prefs User preferences.
	 */
	private function render_group( string $group, string $title, array $seen, Preferences $prefs ): void {
		$ids = array_keys( array_filter( $seen, fn ( array $entry ): bool => $group === $entry['group'] ) );

		if ( [] === $ids ) {
			return;
		}

		$saved  = $prefs->order( $group );
		$ids    = Node_Order::apply( array_map( strval( ... ), $ids ), $saved );
		$hidden = $prefs->hidden();
		?>
		<tr>
			<th scope="row" id="<?php echo esc_attr( "wp-admin-bar-tools-{$group}-title" ); ?>"><?php echo esc_html( $title ); ?></th>
			<td>
				<ol
					class="wp-admin-bar-tools-list"
					data-wp-admin-bar-tools-list
					aria-labelledby="<?php echo esc_attr( "wp-admin-bar-tools-{$group}-title" ); ?>"
				>
					<?php foreach ( $ids as $id ) : ?>
						<li class="wp-admin-bar-tools-item" data-label="<?php echo esc_attr( $seen[ $id ]['label'] ); ?>">
							<input type="hidden" name="<?php echo esc_attr( self::FIELD ); ?>[order][<?php echo esc_attr( $group ); ?>][]" value="<?php echo esc_attr( $id ); ?>" />
							<span class="wp-admin-bar-tools-label"><?php echo esc_html( $seen[ $id ]['label'] ); ?></span>
							<?php if ( $prefs->has_order() && ! in_array( $id, $saved, true ) ) : ?>
								<em class="wp-admin-bar-tools-new"><?php esc_html_e( 'New', 'wp-admin-bar-tools' ); ?></em>
							<?php endif; ?>
							<label class="wp-admin-bar-tools-hide">
								<input
									type="checkbox"
									name="<?php echo esc_attr( self::FIELD ); ?>[hidden][]"
									value="<?php echo esc_attr( $id ); ?>"
									<?php checked( in_array( $id, $hidden, true ) ); ?>
									<?php disabled( in_array( $id, Preferences::LOCKED, true ) ); ?>
								/>
								<?php esc_html_e( 'Hide', 'wp-admin-bar-tools' ); ?>
								<span class="screen-reader-text"><?php echo esc_html( $seen[ $id ]['label'] ); ?></span>
								<?php if ( in_array( $id, Preferences::LOCKED, true ) ) : ?>
									<span class="description"><?php esc_html_e( '(always shown)', 'wp-admin-bar-tools' ); ?></span>
								<?php endif; ?>
							</label>
						</li>
					<?php endforeach; ?>
				</ol>
			</td>
		</tr>
		<?php
	}

	/**
	 * Save the section when the profile form is submitted.
	 *
	 * @param int $user_id Profile user ID.
	 */
	#[Action( 'personal_options_update' )]
	public function save( int $user_id ): void {
		$nonce = $_POST[ self::NONCE ] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if (
			get_current_user_id() !== $user_id
			|| ! current_user_can( 'edit_user', $user_id )
			|| ! is_string( $nonce )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), self::NONCE )
		) {
			return;
		}

		$prefs = new Preferences( $user_id );
		$input = isset( $_POST[ self::FIELD ] ) && is_array( $_POST[ self::FIELD ] )
			? wp_unslash( $_POST[ self::FIELD ] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Restricted to recorded IDs below.
			: [];

		if ( ! empty( $input['reset'] ) ) {
			$prefs->reset();
			return;
		}

		// Only accept IDs the bar has actually shown this user.
		$known = array_map( strval( ... ), array_keys( ( new Seen_Nodes( $user_id ) )->all() ) );
		$keep  = fn ( mixed $ids ): array => is_array( $ids ) ? array_values( array_intersect( array_filter( $ids, is_string( ... ) ), $known ) ) : [];
		$order = is_array( $input['order'] ?? null ) ? $input['order'] : [];

		$prefs->save(
			[
				'order'    => [
					'left'  => $keep( $order['left'] ?? [] ),
					'right' => $keep( $order['right'] ?? [] ),
				],
				'hidden'   => $keep( $input['hidden'] ?? [] ),
				'overflow' => '1' === ( $input['overflow'] ?? '1' ),
			]
		);
	}
}
