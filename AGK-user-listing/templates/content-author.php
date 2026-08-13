<?php
/**
 * The Template for displaying Author listings
 *
 * Override this template by copying it to yourtheme/authors/content-author.php
 *
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

global $user;

$user_info = get_userdata( $user->ID );
$num_posts = count_user_posts( $user->ID );
$email = $user_info->user_email;
?>
<div class="author-block">


<table><tr>
<td>
<?php echo get_avatar( $user->ID, 150 ); ?>
</td>
<td>
<?php echo $user_info->first_name; ?>
</td>
<td>
<?php echo $user_info->last_name; ?>
</td>
<td>
<?php echo '<a href="mailto:' . $email . '">' . $email . '</a>'; ?>
</td>
<td>
<?php echo $user_info->stemsoort; ?>
</td>
</tr></table>
	
</div>