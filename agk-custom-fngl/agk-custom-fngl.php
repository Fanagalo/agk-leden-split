<?php
/**
 * Plugin Name:     AGK Custom (FNGL)
 * Description:     Custom code for the AGK site
 * Author:          Marco van Rijn & Jaap Wiering
 * Author URI:      https://fanagalo.nl
 * Text Domain:     agk-custom-fngl
 * Domain Path:     /languages
 * Version:         1.33
 *
 * @package         Agk_Custom_Fngl
 */

/* - - - - - - - - - - - - - - - - - - - -
 *   1. login form on page with shortcode
 * - - - - - - - - - - - - - - - - - - - */

/* Create a shortcode to add the login form to a page */
add_action( 'init', 'my_add_shortcodes' );

function my_add_shortcodes() {
	add_shortcode( 'my-login-form', 'my_login_form_shortcode' );
}

/* Form for login in backend or as "koorlid" */
function my_login_form_shortcode( $attr ) {

	if ( is_user_logged_in() )
		return '';

	$login  = (isset($_GET['login']) ) ? $_GET['login'] : 0;

	if ( $login === "failed" ) {
  	echo '<p class="login-msg"><strong>FOUT:</strong> Gebruikersnaam of wachtwoord incorrect.<br>
    	Probeer het opnieuw.</p>';
	} elseif ( $login === "empty" ) {
  	echo '<p class="login-msg"><strong>FOUT:</strong> Gebruikersnaam of wachtwoord is leeg.<br>
    	Probeer het opnieuw.</p>';
	}

	// Set up some defaults.
	$defaults = array(
		'label_username' => 'Username',
		'label_password' => 'Password',
		'remember' => false
	);

	// Merge the user input arguments with the defaults.
	$attr = shortcode_atts( $defaults, $attr );

	// Set 'echo' to 'false' because we want it to always return instead of print for shortcodes. 
	// $attr['echo'] = false;

	return wp_login_form( $attr );
} 


/* - - - - - - - - - - - - - - - - - - -
 *   2. redirects to the login page
 * - - - - - - - - - - - - - - - - - - - */

/* redirect to our login page so direct access is not possible anymore */
function redirect_login_page() {
	$login_page  = home_url( '/koorleden/' );
	$page_viewed = basename($_SERVER['REQUEST_URI']);

	if( $page_viewed == "wp-login.php" && $_SERVER['REQUEST_METHOD'] == 'GET') {
		wp_redirect($login_page);
		exit;
	}
}
add_action('init','redirect_login_page');


/* redirect if login failed */
function login_failed() {
	$login_page  = home_url( '/koorleden/' );
	wp_redirect( $login_page . '?login=failed' );
	exit;
}
add_action( 'wp_login_failed', 'login_failed' );

/* redirect if username password is wrong */
function verify_username_password( $user, $username, $password ) {
  $login_page  = home_url( '/koorleden/' );
    if( $username == "" || $password == "" ) {
        wp_redirect( $login_page . "?login=empty" );
        exit;
    }
}
add_filter( 'authenticate', 'verify_username_password', 1, 3);


/* Redirect WordPress Logout to Home Page */
function logout_redirect_home(){
	wp_safe_redirect(home_url());
	exit;
}
add_action('wp_logout', 'logout_redirect_home');


/* Redirect Wordpress login to ledenhome */
function my_loginredirect( $redirect_to, $request, $user ) {
  if ( isset( $user->roles ) && is_array( $user->roles ) ) {
    if( in_array('administrator', $user->roles)) {
      return admin_url();
    } else {
      return home_url() . '/leden-home';
    }
  } else {
      return home_url() . '/leden-home';
  }
}
add_filter('login_redirect', 'my_loginredirect', 10, 3);


/* - - - - - - - - - - - - - - - - - - - 
 *   3. password reset option removed
 * - - - - - - - - - - - - - - - - - - - */

class Password_Reset_Removed
{

  function __construct() 
  {
    add_filter( 'show_password_fields', array( $this, 'disable' ) );
    add_filter( 'allow_password_reset', array( $this, 'disable' ) );
    add_filter( 'gettext',              array( $this, 'remove' ) );
  }

  function disable() 
  {
    if ( is_admin() ) {
      $userdata = wp_get_current_user();
      $user = new WP_User($userdata->ID);
      if ( !empty( $user->roles ) && is_array( $user->roles ) && $user->roles[0] == 'administrator' )
        return true;
    }
    return false;
  }

  function remove($text) 
  {
    return str_replace( array('Wachtwoord vergeten?', 'Wachtwoord vergeten'), '', trim($text, '?') ); 
  }
}

$pass_reset_removed = new Password_Reset_Removed();

/* - - - - - - - - - - - - - - - - - - - 
 *   4. login and logout link in menu
 * - - - - - - - - - - - - - - - - - - - */

add_filter( 'wp_nav_menu_items', 'wti_loginout_menu_link', 10, 2 );
 
function wti_loginout_menu_link( $items, $args ) {
    if (is_user_logged_in()) {
        $items .= '<li class="menu-item"><a href="'. wp_logout_url() .'">Log uit</a></li>';
    } else {
        $items .= '<li class="menu-item"><a href="' . home_url() . '/koorleden/">Log In</a></li>';
    }
   return $items;
}

/* - - - - - - - - - - - - - - - - - - - - - - - - - 
 *   5. no notification mail for new users
 * - - - - - - - - - - - - - - - - - - - - - - - - - */

// disable all new user notification email
if ( ! function_exists( 'wp_new_user_notification' ) ) :
    function wp_new_user_notification( $user_id, $deprecated = null, $notify = '' ) {
        return;
    }
endif;

//uncheck the default checked checkbox to send to the user a notification (when creating a new one)
add_action( 'user_new_form', 'dontchecknotify_register_form' );
function dontchecknotify_register_form() {
    echo '<scr'.'ipt>
    jQuery(document).ready(function($) {
        $("#send_user_notification").removeAttr("checked");
    } );
    </scr'.'ipt>';
}

/* - - - - - - - - - - - - - - - - - - - - - - - - - 
 *   7. custom fields for users
 * - - - - - - - - - - - - - - - - - - - - - - - - - */

/* add additional field in user profile add-edit in wordpress start */
add_action( 'show_user_profile', 'custom_user_fields' );
add_action( 'edit_user_profile', 'custom_user_fields' );
add_action( "user_new_form", "custom_user_fields" );
function custom_user_fields( $user ) 
{
	$lid_vanaf = get_the_author_meta( 'lid_vanaf', $user->ID);
	$lid_tm = get_the_author_meta( 'lid_tm', $user->ID);
    	$stemsoort = get_the_author_meta( 'stemsoort', $user->ID);
?>
	<h3><?php _e("Extra gebruikers info", "blank"); ?></h3>
	<table class="form-table">
     <tr>
        <th>
            <label for="lid_vanaf"><?php _e("Lidmaatschap vanaf"); ?></label>
        </th>
        <td>
            <input type="date" name="lid_vanaf" id="lid_vanaf" value="<?php echo $lid_vanaf;?>" />
        </td>
    </tr>
    <tr>
        <th>
            <label for="lid_tm"><?php _e("Lidmaatschap t/m"); ?></label>
        </th>
        <td>
            <input type="date" name="lid_tm" id="lid_vanaf" value="<?php echo $lid_tm;?>" />
        </td>
    </tr>
    <tr>
        <th>
            <label for="stemsoort"><?php _e("stemsoort"); ?></label>
        </th>
        <td>
            <select name="stemsoort" id="stemsoort" style="width:180px">
            	<option value="">-Keuze stemsoort-</option>
                <option value="Sopraan"   <?php selected( 'Sopraan', get_the_author_meta( 'stemsoort', $user->ID ) ); ?>>Sopraan</option>
                <option value="Alt" <?php selected( 'Alt', get_the_author_meta( 'stemsoort', $user->ID ) ); ?>>Alt</option>
		<option value="Tenor" <?php selected( 'Tenor', get_the_author_meta( 'stemsoort', $user->ID ) ); ?>>Tenor</option>
		<option value="Bas" <?php selected( 'Bas', get_the_author_meta( 'stemsoort', $user->ID ) ); ?>>Bas</option>
            </select>
        </td>
    </tr>
   
</table>
<?php 
}

add_action( 'personal_options_update', 'save_custom_user_fields' );
add_action( 'edit_user_profile_update', 'save_custom_user_fields' );
add_action( 'user_register', 'save_custom_user_fields' );

function save_custom_user_fields( $user_id ) 
{
	if ( !current_user_can( 'edit_user', $user_id ) ) { return false; }
	    update_user_meta( $user_id, 'lid_vanaf', $_POST['lid_vanaf'] );
            update_user_meta( $user_id, 'lid_tm', $_POST['lid_tm'] );
	    update_user_meta( $user_id, 'stemsoort', $_POST['stemsoort'] );
}
/* add additional field in user profile add-edit in wordpress End */


/* - - - - - - - - - - - - - - - - - - - 
 * 8. Custom behaviour for excerpt
 * 
 * With this function HTML will be allowed in the excerpt
 * source: https://wordpress.stackexchange.com/questions/141125/allow-html-in-excerpt/141136#141136
 * 
 * - - - - - - - - - - - - - - - - - - - */

function wpse_allowedtags() {
    // Add custom tags to this string
        return '<iframe><script>,<style>,<br>,<em>,<i>,<ul>,<ol>,<li>,<a>,<p>,<img>,<video>,<audio>,<h3>,<h4>'; 
    }

if ( ! function_exists( 'wpse_custom_wp_trim_excerpt' ) ) : 

    function wpse_custom_wp_trim_excerpt($wpse_excerpt) {
    $raw_excerpt = $wpse_excerpt;
        if ( '' == $wpse_excerpt ) {

            $wpse_excerpt = get_the_content('');
            $wpse_excerpt = strip_shortcodes( $wpse_excerpt );
            $wpse_excerpt = apply_filters('the_content', $wpse_excerpt);
            $wpse_excerpt = str_replace(']]>', ']]&gt;', $wpse_excerpt);
            $wpse_excerpt = strip_tags($wpse_excerpt, wpse_allowedtags()); /*IF you need to allow just certain tags. Delete if all tags are allowed */

            //Set the excerpt word count and only break after sentence is complete.
                $excerpt_word_count = 85;
                $excerpt_length = apply_filters('excerpt_length', $excerpt_word_count); 
                $tokens = array();
                $excerptOutput = '';
                $count = 0;

                // Divide the string into tokens; HTML tags, or words, followed by any whitespace
                preg_match_all('/(<[^>]+>|[^<>\s]+)\s*/u', $wpse_excerpt, $tokens);

                foreach ($tokens[0] as $token) { 

                    if ($count >= $excerpt_length && preg_match('/[\,\;\?\.\!]\s*$/uS', $token)) { 
                    // Limit reached, continue until , ; ? . or ! occur at the end
                        $excerptOutput .= trim($token);
                        break;
                    }

                    // Add words to complete sentence
                    $count++;

                    // Append what's left of the token
                    $excerptOutput .= $token;
                }

            $wpse_excerpt = trim(force_balance_tags($excerptOutput));

	   if ( $count >= $excerpt_word_count ) {  
                $excerpt_end = ' <a href="'. esc_url( get_permalink() ) . '">' . sprintf(__( '[lees verder]', 'wpse' ), get_the_title()) . '</a>'; 
                $excerpt_more = apply_filters('excerpt_more', ' ' . $excerpt_end); 

                //$pos = strrpos($wpse_excerpt, '</');
                //if ($pos !== false)
                // Inside last HTML tag
                //$wpse_excerpt = substr_replace($wpse_excerpt, $excerpt_end, $pos, 0); /* Add read more next to last word */
                //else
                // After the content
                $wpse_excerpt .= $excerpt_more; /*Add read more in new paragraph */
	   } 

            return $wpse_excerpt;   

        }
        return apply_filters('wpse_custom_wp_trim_excerpt', $wpse_excerpt, $raw_excerpt);
    }

endif; 

remove_filter('get_the_excerpt', 'wp_trim_excerpt');
add_filter('get_the_excerpt', 'wpse_custom_wp_trim_excerpt'); 


/* - - - - - - - - - - - - - - - - - - - 
 * 8a. Trim function for classic excerpts related the function above
 * 
 * source: https://wordpress.stackexchange.com/questions/141125/allow-html-in-excerpt/141136#141136
 * - - - - - - - - - - - - - - - - - - - */

function wpse_custom_excerpts($limit) {
    return wp_trim_words(get_the_excerpt(), $limit, '&nbsp;&hellip; [<a href="'. esc_url( get_permalink() ) . '">' . __( 'lees&nbsp;verder', 'wpse' ) . '</a>]');
}

/* - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - 
 * 10. categories for 'leden' not displayed when not logged in
 * - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - */

function exclude_category( $query ) {
  if (!is_user_logged_in() ) {
//   $query->set( 'cat', '-215,-214,-203,-201,-200,-274,-1' );
      $query->set('category__not_in', '1,200,201,203,214,215,274');
  }
}
add_action( 'pre_get_posts', 'exclude_category' );

/* - - - - - - - - - - - - - - - - - - - - 
 * 11. Redirect archives calls to homepage
 * - - - - - - - - - - - - - - - - - - - - */
 
function meks_remove_wp_archives(){
  if (!is_user_logged_in() ) {
  //If we are on tag or date or author archive
  if( is_category() || is_tag() || is_date() || is_author() ) {
  wp_redirect( 'https://www.het-agk.nl/' );    
  }
 }
}

/* - - - - - - - - - - - - - - - - - - - - - - - 
 * 12. Remove version from header NextGEN Gallery
 * - - - - - - - - - - - - - - - - - - - - - - - */

    function global_hide_ngg_version($txt){
      return '';
    }
    add_filter('show_nextgen_version', 'global_hide_ngg_version');

?>