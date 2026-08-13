<?php
/**
 * The Template for displaying Author Search
 *
 * Override this template by copying it to yourtheme/simple-user-listing/search-author.php
 *
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

$search = ( get_query_var( 'as' ) ) ? get_query_var( 'as' )  : '';

?>

<div class="author-search">
		<form method="get" id="sul-searchform" action="<?php the_permalink() ?>">
			<label for="as" class="assistive-text"><?php _e('Zoeken' ,'simple-user-listing');?></label>
			<input type="text" class="field" name="as" id="sul-s" placeholder="<?php _e('Zoek leden' ,'simple-user-listing');?>" value="<?php echo $search; ?>"/>
			<input type="submit" class="submit" id="sul-searchsubmit" value="<?php _e('Zoek leden' ,'simple-user-listing');?>" />
		</form>
	<br>
	<?php
	if( $search ){ ?>
		<p><?php printf( __('Zoek resultaat voor: %s' ,'simple-user-listing'), '<em>' . $search .'</em>' );?></p>
		<a href="<?php the_permalink(); ?>"><?php _e('Terug naar ledenoverzicht' ,'simple-user-listing');?></a>
	<?php } ?>
	<br><br>
</div><!-- .author-search -->