<?php
$ws_version = "2.1.2f";
#
# Version 2.1.2, 8th September 2007,    Removed resize_jpg as Fred moved it to functions.php
# Version 2.1.1, 27th May 2007,     Added 2 new parameters for sig strips.
#                   'start' which controls where to start from
#                   So, instead of listing the first 10 for example
#                   if start is set to 20, it will display from the 20th
#                   which is useful it you want to position multiple things
#                   on your web page. Also, 'type' which defaults to 'watched'
#                   which is the normal sig strip. But if 'type' is set to 'new'
#                   it will show the most recent additions to your owned collection
#                   (by purchase date) as we don't know when you added it.
#                   Put back SetShadow as that was removed in error. But
#                   removed AdjBackgroundImage as that's what is not GD2 compatible.
#                   Fixed the fact I was including jpgraph stuff even if $usejpgraph
#                   was set to false.
# Version 2.1.0, 26th May 2007,     Fixed ws.php not using the format.css.php
#                   Fixed resetting rows for sig strips
#                   Fixed exiting correctly when doing static images
#                   Fixed handling if nothing is watched
#                   Removed SetShadow from fonts as not compatible with GD2.0
#                   Added code to clean imagecachedir if its being used
# Version 2.0.9, 13th April 2007,   Added ability to have multiple rows in signature strips
#                   Fixed scaling of images if they aren't normal sizes
# Version 2.0.8, 6th April 2007,    Some fixes Fred put in for image handling.
#                   Added some code for calling ws.php action=update
#                   when called from incupdate.php.
#                   Added some code to better handle when the putenv fails.
#                   Fixed review discs but calling FixAReviewValue
# Version 2.0.7, 25th February 2007,    Replaced $img_physpath with $img_webpath
# Version 2.0.6, 6th December 2006, Added date formating to sig config.
#                   Fixed problem with 'Watched' & 'watched' instead of '$watched'
#                   Added #MOTD_RAND# and #MOTD_X# for top/bot message to handle
#                   message of the day.
#                   Make sig strips get built at update time
#                   Added WS_SELF to url names.
#                   Added action=phpinfo to report phpinfo
#                   Fixed the fact I wasn't making $user web safe (so it could
#                   have spaces in.
#                   Added $ws_borrowed_is_watched so people that borrow, count as watched
# Version 2.0.5, 9th September 2006,    Added option to expand a user automatically. And year and month.
#                   Added 'info' option to report version.
# Version 2.0.4, 8th September 2006,    Has extra code for configuring all the 'me' stuff.
# Version 2.0.3, 7th August 2006.       Yet again fixed problems with ' and ". Hopefully for
#                                       the last time.
# Version 2.0.2, 6th August 2006.   Fixed problem with ' in title in the detail list.
#                   Changed graph scaling.
# Version 2.0.1, 11th July 2006.    Fixed multiple thumbnails bug in 'best' and 'worst'
#                   like the 'last' thumbnails had.
#                   Fixed problem with ' getting changed to \\' in the T_TITLE.
# Version 2.0.0, 4rd July 2006.     Added the DISTINICT back to fix the problem.
#                   Added sort to mouseover events.
#                   Fixed last thumbnail list. Removed 'DISTINICT' and 'GROUP BY'.
#                   See all the stuff below.
# Version 1.9.9, 1st July 2006.     Fixed handling of missing image in my_watched().
#                   Don't display months where nothing was watched.
#                   Fixed colspan when changing $maxthumbs.
#                   Fixed various link building issues.
#                   Added some scaling to the graphs.
# Version 1.9.8, 30th June 2006.    Added reviewfilm to mouseover if it's present.
#                   Fixed line2 spacing.
#                   Fixed bug with resetting last/most/best/worst when selecting a
#                   different person/year/month.
#                   Fixed duplicate thumb on last if watched by multiple users.
#                   Changed resize_jpg to check if image exists and return unknown.jpg
#                   and also returns thumb of main image if requested size is larger than
#                   the width of the thumbnail.
# Version 1.9.7, 29th June 2006.    Fixed tooltop on images displaying the 'alt' text in buggy browsers.
#                   Added js navigation to select last/most/best/worst.
#                   Fixed rouge <table> tag
# Version 1.9.6, 28th June 2006.    Added best/worst list.
#                   Added toggles to last/most/best/worst and setup defaults.
#                   Moved $me handling to its own function so I can hack it later.
# Version 1.9.5, 27th June 2006.    Fixed image resizing, so it didn't change the
#                   image height and therefore just let the browser
#                   scale it correctly.
#                   Removed the </img> and put just / before closing >
#                   Changed title to use $lang['WATCHED'].
#                   Moved label to be a subheadings for last/most watched.
#                   Added mouseover to last/most watched to popup info about watched
#                   but without the image as we already have it.
#                   Added tiny thumbnail caching. Thanks Cal for sample code
#                   although my version is done via returning the filename rather
#                   than returning the actual image.
# Version 1.9.4, 27th June 2006.    Added last and most watched thumbnails
# Version 1.9.3. 26th June 2006.    More enhancements. Mouseover graphs for
#                   watcher, year and month.
#                   Added globals to control mouseovers.
#                   $ws_watcher, $ws_year, $ws_month & $ws_title
#                   Added sorting by title, running time & timestamp
# Version 1.9.2. 25th June 2006.    Yet another fix for no last name.
# Version 1.9.1. 25th June 2006.    Fix for no last name and double quotes in titles
#                   in the mouseover.
# Version 1.9.0. 24th June 2006.    Total Re-write for multiuser support.
#

# To Do
# -----
# 1. Multiple expanded people/years/months for ya_shin
# 2. *DONE* Well sort of. Obey's handlewatched now at least.
#           Remove IN_SCRIPT but still have my_watched() working without it.
# 3. DONE. Change array handling from $row[0] to $row['xxxx']
# 4. DONE. Check the globals for graphs
# 5. DONE. Enhance thumbcache to also check for no image and also use full image if thumb is missing
# 6. DONE. Remove double line2.
# 7. DONE. Add indicator to nav window for enable/disable.
# 8. DONE. Add code to delete mysql return info
# 9. Change watched() function to not do all 4 in the code, but take an argument of
#    what line to do.
#10. Tidy $sql variables.
#11. DONE. Fix bug where if you have changed what last/most/best/worst is displayed and then click
#    a new person/year/month, it goes back to defaults for last/most/best/worst.
#12. DONE. Check what happens with images don't exist for all the mouseovers.
#13. DONE. Test default sort orders.
#14. Change link building code so it's just a function. Saves changing it everywhere.
#15. Change the limit for $maxthumbs so that it works out the max based upon window width (for ws not me routine).


if (!defined('IN_SCRIPT'))
    define('IN_SCRIPT', 1);

include_once('global.php');
$WS_SELF = 'ws.php';

global $ClassColors;
$ColScheme = "this.T_BGCOLOR='$ClassColor[2]';this.T_TITLECOLOR='$ClassColor[17]';this.T_BORDERCOLOR='$ClassColor[5]'";

if (!isset($me)) $me='';
if (!isset($action)) $action = '';
if (!isset($watched)) $watched = 'Watched';
if (!isset($borrowed)) $borrowed = 'Borrowed';

if (!isset($searchby)) $searchby = '';
if (!isset($searchtext)) $searchtext = '';
if ($searchtext == '') $searchby = '';

$ws_wb = "(eventtype='$watched'";
if (isset($ws_borrowed_is_watched) && $ws_borrowed_is_watched)
    $ws_wb .= "OR eventtype='$borrowed'";

$ws_wb .= ')';

// Only the importer may generate static images. Keep external image links.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    if (!$me || $action) {
        http_response_code(410);
        exit;
    }
}
if ($action == 'update') {
    if (isset($profiles) && isset($imagecachedir) && is_dir($imagecachedir) && is_writeable($imagecachedir)) {
        echo "{$lang['WS']['STATIC']}:";
        foreach($profiles as $profilename => $profiledata) {
            my_watched($profilename);
            echo " $profilename";
        }

        echo ". {$lang['WS']['DONE']}$eoln";

# Tidy the imagecache

        $ct = time();
        $minus30 = $ct - (30 * 24*60*60);
        $removed = 0;

        $dir = @opendir($imagecachedir);
        if ($dir) {
            echo "{$lang['WS']['CLEAN']}:";
            while ($entry = readdir($dir)) {
                if ($entry != '..' && $entry != '.' && $entry != 'index.html' && $entry != 'index.htm') {
//                  $lm = filemtime($imagecachedir . $entry);
//  I think we want to cache most frequently used images, and I think that using filemtime()
//  causes us to cache most frequently *changed* files. fileatime() should tell us the most
//  frequently *accessed* files ... now, if atime updates are turned off (UNiX) or not supported (FAT)
//  then I expect that the ctime() is returned.
                    $lm = fileatime($imagecachedir . $entry);
                    if ($lm < $minus30) {
                        $ret = @unlink($imagecachedir . $entry);
                    }
                }
            }
            echo " {$lang['WS']['DONE']}$eoln";
        }
# end of tidy
    }
}
if ($me) {
    my_watched($me);
    exit;
}

function my_watched($me) {
global $db, $DVD_TABLE, $DVD_EVENTS_TABLE, $DVD_USERS_TABLE, $lang, $watched, $user, $year, $line, $handleadult, $IsPrivate, $numcols, $maxthumbs;
global $img_physpath, $img_webpath, $jpgraphlocation, $profiles, $ws_wb;
global $imagecachedir, $action, $gdfp, $DVD_TAGS_TABLE, $CullDupsFromWatched, $me_updating, $GDFontPathOverride;

#   Ok, here's what all the $me_* do :-
#       $me_nick = nickname to display (will use firstname if not set)
#       $me_first = firstname that dvdprofiler uses
#       $me_last = lastname that dvdprofiler uses
#       $me_width = width of image (pixels)
#       $me_height = height of image (pixels)
#       $me_num = number columns of thumbnails
#       $me_rows = number rows thumbnails
#       $me_start = number to start at (instead of 0)
#       $me_bgcol = background colour
#       $me_font = font name to use for text
#       $me_fontcol = font colour
#       $me_fontsize = font size
#       $me_hborder = border size (pixels) on top and bottom
#       $me_wborder = border size (pixels) on left and right
#       $me_padding = padding between thumbnails (pixels)
#       $me_space = padding on outside left of image
#       $me_topmsg = top message to display
#       $me_topalign = "l" (l, r, c)
#       $me_botmsg = botoom message to display
#       $me_botalign = "r" (l, r, c)
#       $me_quality = quality of thumbnail images (0 worst - 100 best)
#       $me_datefmt = format that dates should be displayed in
#       $me_type = 'watched' (watched or new)
#       $me_filter = '' (really only useful if type is 'watched' in which case it might be 'and collectionnumber'
#
#   Ok, some rules.
#       if none of this lot are set it defaults to :-
#           $me_width = 60, $me_height = $me_width*7/5, $me_num = 10, $me_rows = 1, $me_start = 0, $me_bgcol = (C8,C8,C8)
#           $me_font = arial, $me_fontcol = (0,0,0), $me_fontsize = 10, $me_hborder = 3, $me_wborder = 6, $me_padding = 6
#           $me_topmsg = "What #NAME#'s Watched Recently", $me_botmsg = "As of #DATE#", $me_quality = 80, $me_topalign = "c"
#           $me_botalign = "l", $me_datefmt = $lang[SHORTDATEFORMAT], $me_type = 'watched', $me_filter = '', $me_space = 0.
#

    if (!isset($profiles)) $profiles = array();
    if (!isset($me_first)) $me_first = "";
    if (!isset($me_last)) $me_last = "";
    if (!isset($me_width)) $me_width = 60;
    if (!isset($me_height)) $me_height = $me_width*7/5;
    if (!isset($me_num)) $me_num = 10;
    if (!isset($me_rows)) $me_rows = 1;
    if (!isset($me_start)) $me_start = 0;
    if (!isset($me_bgcol)) $me_bgcol = "C8C8C8";
    if (!isset($me_font)) $me_font = "arial.ttf";
    if (!isset($me_fontcol)) $me_fontcol = "000000";
    if (!isset($me_fontsize)) $me_fontsize = 10;
    if (!isset($me_hborder)) $me_hborder = 3;
    if (!isset($me_wborder)) $me_wborder = 6;
    if (!isset($me_padding)) $me_padding = 6;
    if (!isset($me_space)) $me_space = 0;
    if (!isset($me_topmsg)) $me_topmsg = "What #NAME#'s Watched Recently.";
    if (!isset($me_botmsg)) $me_botmsg = "As of #DATE#";
    if (!isset($me_topalign)) $me_topalign = "c";
    if (!isset($me_botalign)) $me_botalign = "l";
    if (!isset($me_quality)) $me_quality = 80;
    if (!isset($me_datefmt)) $me_datefmt = $lang['SHORTDATEFORMAT'];
    if (!isset($me_type)) $me_type = 'watched';
    if (!isset($me_filter)) $me_filter = '';
    //DJ Doena
    if (!isset($me_excludetag)) $me_excludetag = '';
    if (!isset($me_includetag)) $me_includetag = '';
    if (!isset($me_createmap)) $me_createmap = false;
    if (!isset($me_maptoprofilerpath)) $me_maptoprofilerpath = "";
    if (!isset($me_mapwithdate)) $me_mapwithdate = false;
    if (!isset($me_includetags)) $me_includetags = '';
    //DJ Doena end

    if (!isset($me_nick)) $me_nick = '';

#   Determine what to set based upon the profile.

    if (array_key_exists($me, $profiles)) {
        foreach($profiles[$me] as $prokey => $proval) {
            switch($prokey) {
                case "nick":
                    $me_nick = $proval;
                    break;
                case "first":
                    $me_first = $proval;
                    break;
                case "last":
                    $me_last = $proval;
                    break;
                case "width":
                    $me_width = $proval;
                    break;
                case "height":
                    $me_height = $proval;
                    break;
                case "num":
                    $me_num = $proval;
                    break;
                case "rows":
                    $me_rows = $proval;
                    break;
                case "start":
                    $me_start = $proval;
                    break;
                case "bgcol":
                    $me_bgcol = $proval;
                    break;
                case "font":
                    $me_font = $proval;
                    break;
                case "fontcol":
                    $me_fontcol = $proval;
                    break;
                case "fontsize":
                    $me_fontsize = $proval;
                    break;
                case "hborder":
                    $me_hborder = $proval;
                    break;
                case "wborder":
                    $me_wborder = $proval;
                    break;
                case "padding":
                    $me_padding = $proval;
                    break;
                case "space":
                    $me_space = $proval;
                    break;
                case "topmsg":
                    $me_topmsg = $proval;
                    break;
                case "botmsg":
                    $me_botmsg = $proval;
                    break;
                case "topalign":
                    $me_topalign = $proval;
                    break;
                case "botalign":
                    $me_botalign = $proval;
                    break;
                case "quality":
                    $me_quality = $proval;
                    break;
                case "datefmt":
                    if ($proval <> "")
                        $me_datefmt = $proval;
                    break;
                case "type":
                    $me_type = $proval;
                    break;
                case "filter":
                    $me_filter = $proval;
                    break;
                //DJ Doena
                case "excludetag":
                    $me_excludetag = $proval;
                    break;
                case "includetag":
                    $me_includetag = $proval;
                    break;
                case "createmap":
                    $me_createmap = $proval;
                    break;
                case "maptoprofilerpath":
                    $me_maptoprofilerpath = $proval;
                    break;
                case "mapwithdate":
                    $me_mapwithdate = $proval;
                    break;
                case "includetags":
                    $me_includetags = $proval;
                    break;
                //DJ Doena end
            }
        }
    } else {
# didn't find the profile
        echo "I'm sorry, but profile ($me) doesn't exist";
    foreach ($profiles as $key => $val)
        if (isset($val['last']))
            $profiles[$key]['last'] = HideName($profiles[$key]['last']);
echo "<pre>\$me="; print_r($me);echo "\n\$profiles="; print_r($profiles);
        exit;
    }

    if ($GDFontPathOverride != '') {
            @putenv('GDFONTPATH=' . $GDFontPathOverride);
    }

#   No nickname? use the firstname
    if ($me_nick == '')
        $me_nick = $me_first;

    if ( $me_type == 'watched' ) {

#   Check the namelist first
        $cmd = "SELECT DISTINCT e.id,title,d.sorttitle,mediabannerfront,custommediatype,originaltitle,timestamp FROM $DVD_TABLE d, $DVD_EVENTS_TABLE e, $DVD_USERS_TABLE u WHERE e.id=d.id AND e.uid=u.uid AND $ws_wb";
        $cmd .= " $me_filter AND firstname='$me_first' AND lastname='$me_last'";
    }

    else if ( $me_type == 'new' ) {
        $cmd = "SELECT id, title, mediabannerfront, custommediatype, originaltitle, purchasedate AS timestamp FROM $DVD_TABLE WHERE collectiontype='owned' $me_filter";
        //$cmd = "SELECT id, title, purchasedate AS timestamp FROM $DVD_TABLE WHERE collectiontype='owned' $me_filter";
    }
    else {
        $cmd = "SELECT d.id, title, mediabannerfront, custommediatype, originaltitle, purchasedate as timestamp FROM $DVD_TABLE d, $DVD_TAGS_TABLE t WHERE fullyqualifiedname='$me_type' AND d.id=t.id AND collectiontype='owned' $me_filter";
    }

#   Never display adult as we're going to enhance this bit to cache the image
    $cmd .= " AND isadulttitle=0";

    $mt = $me_num * $me_rows;
//DJ Doena
/* original code:
    if ( $me_type == 'watched' ) {
        $cmd .= " ORDER BY timestamp DESC LIMIT $me_start,$mt";
    }
    else if ( $me_type == 'new' ) {
        $cmd .= " ORDER BY timestamp DESC, title LIMIT $me_start,$mt";
    }
    else {
        $cmd .= " ORDER BY timestamp DESC, title LIMIT $me_start,$mt";
    }
*/
    $cmd .= " ORDER BY timestamp DESC, sorttitle DESC";
    if (!$CullDupsFromWatched && $me_excludetag == '' && $me_includetag == '' && !is_array($me_includetags)) {
        $cmd .= " LIMIT $me_start,$mt";
    }
    //DJ Doena end
//DebugLog($cmd);
#   Ok, get the time of the last watched movie. We'll use that if they want the
#   data, rather than the timestamp on the xml.
    $sql8 = $db->sql_query($cmd) or die($db->sql_error());
    $row = $db->sql_fetch_array($sql8);
    $timestamp = $row['timestamp'];
    if ( !$timestamp )
        return;

    $db->sql_freeresult($sql8);
    if ( $me_type == 'watched' ) {
        list($tdate, $ttime) = explode(' ',$timestamp);
        list($tyear, $tmonth, $tday) = explode('-', $tdate);
        list($thour, $tmin, $tsec) = explode(':',$ttime);
        $tm = mktime($thour, $tmin, $tsec, $tmonth, $tday, $tyear);

    }
    //DJ Doena
    /* original code:
    else if ( $me_type == 'new' ) {
        $tm = $timestamp;
    }
    */
    //DJ Doena end
    else {
        $tm = $timestamp;
    }

    $thedatetime = fix88595(ucwords(strftimeReplacement($me_datefmt, $tm)));

#   Ok, work out the size of the text to be displayed.
    $ttext = preg_replace('/#NAME#/', $me_nick, $me_topmsg);
    $ttext = preg_replace('/#DATE#/', $thedatetime , $ttext);

    if (preg_match('/#MOTD_RAND#/', $ttext, $matches) != 0) {
        srand((float)microtime()*1000000);
        $rnd = rand(0,count($ws_motd)-1);
        $ttext = str_replace($matches[0], $ws_motd[$rnd], $ttext);
    }

    if (preg_match('/#MOTD_\d+#/', $ttext, $matches) != 0 ) {
        if (preg_match('/\d+/', $matches[0], $newmatches) != 0) {
            $ttext = str_replace($matches[0], $ws_motd[$newmatches[0]], $ttext);
        }
    }

    $tbox = ImageTTFBBox($me_fontsize, 0, $me_font, $ttext);
    $th = $tbox[1] - $tbox[5];
    $tw = $tbox[4] - $tbox[0];
    $btext = preg_replace('/#NAME#/', $me_nick, $me_botmsg);
    $btext = preg_replace('/#DATE#/', $thedatetime , $btext);
    if (preg_match('/#MOTD_RAND#/', $btext, $matches) != 0) {
        srand((float)microtime()*1000000);
        $rnd = rand(0, count($ws_motd)-1);
        $btext = str_replace($matches[0], $ws_motd[$rnd], $btext);
    }

    if (preg_match('/#MOTD_\d+#/', $btext, $matches) != 0 ) {
        if (preg_match('/\d+/', $matches[0], $newmatches) != 0) {
            $btext = str_replace($matches[0], $ws_motd[$newmatches[0]], $btext);
        }
    }

    $bbox = ImageTTFBBox($me_fontsize, 0, $me_font, $btext);
    $bh = $bbox[1] - $bbox[5];
    $bw = $bbox[4] - $bbox[0];

#   Now work out the size of the box we need to put it all in
#   Height :- hborder + ((height of thumb + hborder) * rows) + height of ttext + height of btext)
    $new_h = $me_hborder + (($me_height + $me_hborder) * $me_rows) + $th + $bh + $me_hborder;
#echo "hborder is $me_hborder\n";
#echo "height h is $me_height\n";
#echo "th is $th\n";
#echo "bh is $bh\n";
#echo "new h is $new_h\n";
#exit;
    $new_h = intval(($new_h+1)/2)*2;
#   Width  :- (width of thumb * number of thumbs) + ((number of thumbs - 1) * padding) + (border * 2).
#         Then check if it's smaller than the width we need for the text.
    $new_w = $me_width * $me_num + ($me_padding * ($me_num - 1)) + (2 * $me_wborder) + $me_space;
    $new_w = intval(($new_w+1)/2)*2;
    if ( ($tw + (2 * $me_wborder)) > $new_w) {
        $ob = $me_wborder;
        $me_wborder = intval(($tw + (2 * $ob) - $new_w) / 2);
        if ($ob > $me_wborder) $me_wborder = $ob;
        $new_w = $tw + (2 * $ob);
    }
    if ( ($bw + (2 * $me_wborder)) > $new_w) {
        $ob = $me_wborder;
        $me_wborder = intval(($bw + (2 * $ob) - $new_w) / 2);
        if ($ob > $me_wborder) $me_wborder = $ob;
        $new_w = $bw + (2 * $ob);
    }
    $im2 = ImageCreateTrueColor($new_w, $new_h);

#   Create some colours
    $int = hexdec($me_bgcol);
    $arr = array('red' => 0xFF & ($int >> 0x10), 'green' => 0xFF & ($int >> 0x8), 'blue' => 0xFF & $int);
    $bgcol = ImageColorAllocate($im2, $arr['red'], $arr['green'], $arr['blue']);
    $int = hexdec($me_fontcol);
    $arr = array('red' => 0xFF & ($int >> 0x10), 'green' => 0xFF & ($int >> 0x8), 'blue' => 0xFF & $int);
    $fontcol = ImageColorAllocate($im2, $arr['red'], $arr['green'], $arr['blue']);

#   Now create the empty box with our bgcol
    ImageFill($im2, 0, 0, $bgcol);

#   Now put the top text in
    $th2 = intval($th / 2) + 3;
    $xoff = $me_wborder + $me_space;
    $me_topalign = strtolower($me_topalign);
    if ($me_topalign == 'r')
        $xoff = $new_w - $me_wborder - $tw;
    if ($me_topalign == 'c')
        $xoff = $me_space + (($new_w - $me_space) / 2) - ($tw / 2);
    ImageTTFText($im2, $me_fontsize, 0, $xoff, $me_hborder + $th2, $fontcol, $me_font, $ttext);

#   Now put the bottom text in
    $bh2 = intval($bh / 2) + 3;
    $xoff = $me_wborder + $me_space;
    $me_botalign = strtolower($me_botalign);
    if ($me_botalign == 'r')
        $xoff = $new_w - $me_wborder - $bw;
    if ($me_botalign == 'c')
        $xoff = $me_space + (($new_w - $me_space) / 2) - ($bw / 2);

    $tvo = ($me_height + $me_hborder) * $me_rows + $me_hborder + $th + $bh2 + ($me_hborder / 2);
    #ImageTTFText($im2, $me_fontsize, 0, $xoff, $me_hborder + $th + $me_height + $bh2 + $me_hborder, $fontcol, $me_font, $btext);
    ImageTTFText($im2, $me_fontsize, 0, $xoff, $tvo, $fontcol, $me_font, $btext);

    //DJ Doena
    if ($me_createmap) {
        $imagemap ="<map id=\"$me\" name=\"$me\">";
    }
    //DJ Doena end

#   Now add the thumbnails
    $tcount = 0;
    $crow = 0;
    $sql8 = $db->sql_query($cmd) or die($db->sql_error());
    //DJ Doena
    $addedPictures = 0;
    //DJ Doena end
    $LastIDWatched = '';
    while ($row = $db->sql_fetch_array($sql8)) {
        //DJ Doena
        if ($me_excludetag != '') {
            $tagcmd = "SELECT COUNT(*) as cnt FROM $DVD_TAGS_TABLE WHERE id = '$row[id]' AND name = '$me_excludetag'";
            $tagsql = $db->sql_query($tagcmd) or die($db->sql_error());
            $tagrow = $db->sql_fetch_array($tagsql);
            if($tagrow['cnt'] != 0) {
                continue;
            }
        }
        if ($me_includetag != '') {
            $tagcmd = "SELECT COUNT(*) as cnt FROM $DVD_TAGS_TABLE WHERE id = '$row[id]' AND name = '$me_includetag'";
            $tagsql = $db->sql_query($tagcmd) or die($db->sql_error());
            $tagrow = $db->sql_fetch_array($tagsql);
            if($tagrow['cnt'] == 0) {
                continue;
            }
        }
        if(is_array($me_includetags)) {
            $tagcmd = "SELECT COUNT(*) as cnt FROM $DVD_TABLE ot WHERE id = '$row[id]'";
            foreach($me_includetags as $includetag) {
                $tagcmd .= "AND EXISTS (SELECT id FROM $DVD_TAGS_TABLE it WHERE it.id = ot.id AND it.name = '$includetag')";
            }
            //echo("<br>" . $tagcmd);
            $tagsql = $db->sql_query($tagcmd) or die($db->sql_error());
            $tagrow = $db->sql_fetch_array($tagsql);
            //echo(" ==> " . $tagrow['cnt']);
            if($tagrow['cnt'] == 0) {
                continue;
            }
        }
        //DJ Doena end

        if ($CullDupsFromWatched && ($LastIDWatched == $row['id']))
            continue;
        $LastIDWatched = $row['id'];

        if ($tcount % $me_num == 0) {
            $ic = 0;
            $voffset = $me_hborder + $th + ($crow * ($me_height + $me_hborder));
            $crow ++;
        }

        $tcount++;

#       New code for caching of the thumbnails
        $me_updating = $me;
        $filename = resize_jpg($row, 'f', $me_width, $me_quality, $me_height, $me_bgcol);
#       Wow was that it! Much smaller than before

        $imagedata = getimagesize($filename);
        $w = $imagedata[0];
        $h = $imagedata[1];
        $image = ImageCreateFromJPEG($filename);
        $hoffset = $me_wborder+$me_space+($ic*$me_width)+($ic*$me_padding);
# this is where I need to add the code to position non standard images correctly.
        $ir = $h / $w;
        $tr = $me_height / $me_width;

        //DJ Doena
        if($me_createmap) {
            $imagemap .= "\n<area shape=\"rect\"";
            $imagemap .= " coords=\"$hoffset,$voffset,".($hoffset + $w).",".($voffset+$h)."\"";
            $imagemap .= " href=\"$me_maptoprofilerpath?lastmedia=$row[id]\"";
            if((strpos($me, "_en") !== false) && ($row['originaltitle'] != '')) {
                $formattedTitle = htmlentities($row['originaltitle']);
            }
            else {
                $formattedTitle = htmlentities($row['title']);
            }
            if($me_mapwithdate) {
                $formattedTitle .= ' (' . fix88595(ucwords(strftimeReplacement($me_datefmt, strtotime($row['timestamp'])))) . ')';
            }
            $imagemap .= " alt=\"$formattedTitle\" title=\"$formattedTitle\" />";
        }
        //DJ Doena end

        $ih = $me_height;
        $iho = 0;
        if ( $ir < $tr ) {
            $ih = $me_width * $ir;
            $iho = ($me_height - $ih) / 2;
        }

        ImageCopyResampled ($im2, $image, $hoffset, $voffset + $iho, 0, 0, $me_width, $ih, $w, $h);
        ImageDestroy($image);   // fjw added - plug memory leak
        $ic++;
        //DJ Doena
        $addedPictures++;
        if($addedPictures == $mt) {
            break;
        }
        //DJ Doena end
    }
    $db->sql_freeresult($sql8);
    $filename = '';
    if ( $action ) {
        $filename = $imagecachedir . $me . '.jpg';
        @unlink($filename);
    }
    else {
        SendNoCacheHeaders('Content-Type: image/jpeg');
    }
    ImageJPEG($im2, $filename, $me_quality);
    ImageDestroy($im2); // fjw added plug memory leak

  //DJ Doena
  # code for imagemap
  if($me_createmap) {
    $imagemap .= "\n</map>\n";
    $imagemapfile = $imagecachedir . $me . '.map';
    $fh = fopen($imagemapfile, 'w') or die("can't open file");
    fwrite($fh, $imagemap);
    fclose($fh);
  }
  # end code

    return;
}
