<?php
// The toplist's sitemap for search engines: sitemap.xml in ToplistX's folder, written after
// every rebuild of the ranking pages. It lists the ranking pages under install_url, at the
// addresses visitors use (a folder's index.html by the folder's address). A page's file is
// Document Root + filename, so its address is the site's origin + / + filename. The suite's
// server makes the file and lets ToplistX write it; robots.txt points to it.

if( !defined('ToplistX') ) die("Access denied");

/**
 * Write sitemap.xml. Returns null, or what went wrong.
 */
function SitemapWrite()
{
    global $C, $DB;

    $install = rtrim($C['install_url'], '/');
    $parts = parse_url($install);
    if( empty($parts['scheme']) || empty($parts['host']) )
    {
        return "install_url '$install' is not a full address";
    }
    $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    $doc_root = !empty($C['document_root']) ? rtrim($C['document_root'], '/') : $GLOBALS['BASE_DIR'];

    $urls = array();
    $result = $DB->Query('SELECT `filename` FROM `tlx_pages` ORDER BY `build_order`');
    while( $page = $DB->NextRow($result) )
    {
        $filename = ltrim((string)$page['filename'], '/');
        $url = $origin . '/' . implode('/', array_map('rawurlencode', explode('/', $filename)));
        $url = preg_replace('~/index\.s?html?$~i', '/', $url);

        // Only pages under the toplist's own address: the sitemap is in its folder
        if( $url !== "$install/" && strpos($url, "$install/") !== 0 )
        {
            continue;
        }

        $file = "$doc_root/$filename";
        $urls[$url] = is_file($file) ? filemtime($file) : null;
    }
    $DB->Free($result);

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" .
           '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach( $urls as $url => $changed )
    {
        $xml .= '  <url><loc>' . htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>' .
                ($changed ? '<lastmod>' . gmdate('Y-m-d\TH:i:s\Z', $changed) . '</lastmod>' : '') . "</url>\n";
    }
    $xml .= "</urlset>\n";

    // In place: the file is ToplistX's, but the folder is not
    $file = "{$GLOBALS['BASE_DIR']}/sitemap.xml";
    if( is_file($file) && file_get_contents($file) === $xml )
    {
        return null;
    }
    if( @file_put_contents($file, $xml, LOCK_EX) === FALSE )
    {
        return "cannot write $file";
    }

    return null;
}

?>
