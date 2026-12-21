<?php

namespace App\Helpers;

use Config;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Helpers
{
  public static function appClasses()
  {

    $data = config('custom.custom');


    // default data array
    $DefaultData = [
      'myLayout' => 'vertical',
      'myTheme' => 'theme-default',
      'myStyle' => 'light',
      'myRTLSupport' => true,
      'myRTLMode' => true,
      'hasCustomizer' => true,
      'showDropdownOnHover' => true,
      'displayCustomizer' => true,
      'contentLayout' => 'compact',
      'headerType' => 'fixed',
      'navbarType' => 'fixed',
      'menuFixed' => true,
      'menuCollapsed' => false,
      'footerFixed' => false,
      'customizerControls' => [
        'rtl',
        'style',
        'headerType',
        'contentLayout',
        'layoutCollapsed',
        'showDropdownOnHover',
        'layoutNavbarOptions',
        'themes',
      ],
      //   'defaultLanguage'=>'en',
    ];

    // if any key missing of array from custom.php file it will be merge and set a default value from dataDefault array and store in data variable
    $data = array_merge($DefaultData, $data);

    // All options available in the template
    $allOptions = [
      'myLayout' => ['vertical', 'horizontal', 'blank', 'front'],
      'menuCollapsed' => [true, false],
      'hasCustomizer' => [true, false],
      'showDropdownOnHover' => [true, false],
      'displayCustomizer' => [true, false],
      'contentLayout' => ['compact', 'wide'],
      'headerType' => ['fixed', 'static'],
      'navbarType' => ['fixed', 'static', 'hidden'],
      'myStyle' => ['light', 'dark', 'system'],
      'myTheme' => ['theme-default', 'theme-bordered', 'theme-semi-dark'],
      'myRTLSupport' => [true, false],
      'myRTLMode' => [true, false],
      'menuFixed' => [true, false],
      'footerFixed' => [true, false],
      'customizerControls' => [],
      // 'defaultLanguage'=>array('en'=>'en','fr'=>'fr','de'=>'de','ar'=>'ar'),
    ];

    //if myLayout value empty or not match with default options in custom.php config file then set a default value
    foreach ($allOptions as $key => $value) {
      if (array_key_exists($key, $DefaultData)) {
        if (gettype($DefaultData[$key]) === gettype($data[$key])) {
          // data key should be string
          if (is_string($data[$key])) {
            // data key should not be empty
            if (isset($data[$key]) && $data[$key] !== null) {
              // data key should not be exist inside allOptions array's sub array
              if (!array_key_exists($data[$key], $value)) {
                // ensure that passed value should be match with any of allOptions array value
                $result = array_search($data[$key], $value, 'strict');
                if (empty($result) && $result !== 0) {
                  $data[$key] = $DefaultData[$key];
                }
              }
            } else {
              // if data key not set or
              $data[$key] = $DefaultData[$key];
            }
          }
        } else {
          $data[$key] = $DefaultData[$key];
        }
      }
    }
    $styleVal = $data['myStyle'] == "dark" ? "dark" : "light";
    if (isset($_COOKIE['style'])) {
      $styleVal = $_COOKIE['style'];
    }
    //layout classes
    $layoutClasses = [
      'layout' => $data['myLayout'],
      'theme' => $data['myTheme'],
      'style' => $styleVal,
      'styleOpt' => $data['myStyle'],
      'rtlSupport' => $data['myRTLSupport'],
      'rtlMode' => $data['myRTLMode'],
      'textDirection' => $data['myRTLMode'],
      'menuCollapsed' => $data['menuCollapsed'],
      'hasCustomizer' => $data['hasCustomizer'],
      'showDropdownOnHover' => $data['showDropdownOnHover'],
      'displayCustomizer' => $data['displayCustomizer'],
      'contentLayout' => $data['contentLayout'],
      'headerType' => $data['headerType'],
      'navbarType' => $data['navbarType'],
      'menuFixed' => $data['menuFixed'],
      'footerFixed' => $data['footerFixed'],
      'customizerControls' => $data['customizerControls'],
    ];

    // sidebar Collapsed
    if ($layoutClasses['menuCollapsed'] == true) {
      $layoutClasses['menuCollapsed'] = 'layout-menu-collapsed';
    }

    // Header Type
    if ($layoutClasses['headerType'] == 'fixed') {
      $layoutClasses['headerType'] = 'layout-menu-fixed';
    }
    // Navbar Type
    if ($layoutClasses['navbarType'] == 'fixed') {
      $layoutClasses['navbarType'] = 'layout-navbar-fixed';
    } elseif ($layoutClasses['navbarType'] == 'static') {
      $layoutClasses['navbarType'] = '';
    } else {
      $layoutClasses['navbarType'] = 'layout-navbar-hidden';
    }

    // Menu Fixed
    if ($layoutClasses['menuFixed'] == true) {
      $layoutClasses['menuFixed'] = 'layout-menu-fixed';
    }


    // Footer Fixed
    if ($layoutClasses['footerFixed'] == true) {
      $layoutClasses['footerFixed'] = 'layout-footer-fixed';
    }

    // RTL Supported template
    if ($layoutClasses['rtlSupport'] == true) {
      $layoutClasses['rtlSupport'] = '/rtl';
    }

    // RTL Layout/Mode
    if ($layoutClasses['rtlMode'] == true) {
      $layoutClasses['rtlMode'] = 'rtl';
      $layoutClasses['textDirection'] = 'rtl';
    } else {
      $layoutClasses['rtlMode'] = 'ltr';
      $layoutClasses['textDirection'] = 'ltr';
    }

    // Show DropdownOnHover for Horizontal Menu
    if ($layoutClasses['showDropdownOnHover'] == true) {
      $layoutClasses['showDropdownOnHover'] = true;
    } else {
      $layoutClasses['showDropdownOnHover'] = false;
    }

    // To hide/show display customizer UI, not js
    if ($layoutClasses['displayCustomizer'] == true) {
      $layoutClasses['displayCustomizer'] = true;
    } else {
      $layoutClasses['displayCustomizer'] = false;
    }

    return $layoutClasses;
  }

 /**
   * Resize URL for responsive images (Lighthouse).
   * Converts /storage/... or /assets/... to /img/{w}x{h}/{path}
   */
  public static function resizedImageUrl(string $storageUrl, int $width, ?int $height = null): ?string
  {
    $storageUrl = trim($storageUrl);
    if ($storageUrl === '') {
      return null;
    }

    $host = null;
    $query = null;
    $path = $storageUrl;
    if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $storageUrl) || str_starts_with($storageUrl, '//')) {
      $host = parse_url($storageUrl, PHP_URL_HOST);
      $path = preg_replace('#^(?:[a-z][a-z0-9+.-]*:)?//[^/]*#i', '', $storageUrl);
      if ($path === '') {
        $path = '/';
      }
    }

    if (str_contains($path, '?')) {
      [$path, $query] = explode('?', $path, 2);
    }

    if ($path === '') {
      return null;
    }

    if (!empty($host)) {
      $allowedHosts = [];
      try {
        $currentHost = request()->getHost();
        if ($currentHost) {
          $allowedHosts[] = $currentHost;
        }
      } catch (\Throwable $e) {
        // ignore request host lookup failures
      }

      $appUrl = config('app.url');
      if (is_string($appUrl) && $appUrl !== '') {
        $appHost = parse_url($appUrl, PHP_URL_HOST);
        if ($appHost) {
          $allowedHosts[] = $appHost;
        }
      }

      $allowedHosts[] = 'reiskenet.com.tr';
      $allowedHosts[] = 'www.reiskenet.com.tr';

      if (!in_array($host, array_unique($allowedHosts), true)) {
        return null;
      }
    }

    $path = ltrim($path, '/');
    if ($path === '' || str_contains($path, '..')) {
      return null;
    }

    if (str_starts_with($path, 'public/')) {
      $path = 'storage/' . ltrim(substr($path, strlen('public/')), '/');
    }

    $allowedPrefixes = ['storage/', 'uploads/', 'assets/', 'keditor/', 'images/'];
    $allowed = false;
    foreach ($allowedPrefixes as $prefix) {
      if (str_starts_with($path, $prefix)) {
        $allowed = true;
        break;
      }
    }
    if (!$allowed) {
      return null;
    }

    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if ($extension === 'svg') {
      $svgUrl = asset($path);
      if (!empty($query)) {
        $svgUrl .= '?'.$query;
      }
      return self::encodeUrlPath($svgUrl);
    }

    $heightValue = $height ?? 0;
    $needsResize = $width > 0 || $heightValue > 0;

    // Always use /img/ when a width is requested — publicAssetUrl() must not bypass resize
    // (storage symlinks make the full file "exist" under public/ and break srcset).
    if ($needsResize) {
      try {
        return self::encodeUrlPath(url('/img/'.$width.'x'.$heightValue.'/'.$path));
      } catch (\Throwable $e) {
        // fall through to direct asset
      }
    }

    $direct = self::publicAssetUrl($path);
    if ($direct !== null) {
      return $direct;
    }

    return null;
  }

  /**
   * Resize URL with fallback to the original (storefront images).
   */
  public static function optimizedImageUrl(?string $url, int $width, ?int $height = null): ?string
  {
    $url = trim((string) $url);
    if ($url === '' || $width < 1) {
      return $url !== '' ? $url : null;
    }

    return self::resizedImageUrl($url, $width, $height) ?? $url;
  }

  /**
   * @param  list<int>  $widths
   */
  public static function optimizedSrcset(?string $url, array $widths, ?int $height = null): string
  {
    $url = trim((string) $url);
    if ($url === '') {
      return '';
    }

    $parts = [];
    foreach ($widths as $width) {
      $width = (int) $width;
      if ($width < 1) {
        continue;
      }
      $candidate = self::resizedImageUrl($url, $width, $height);
      if ($candidate) {
        $parts[] = $candidate.' '.$width.'w';
      }
    }

    return implode(', ', $parts);
  }

  /**
   * Absolute path to a file under public/ when it exists (for responsive /img/ URLs).
   */
  public static function publicDiskPath(string $path): ?string
  {
    $path = ltrim($path, '/');
    if ($path === '' || str_contains($path, '..')) {
      return null;
    }

    $full = public_path($path);

    return is_file($full) ? $full : null;
  }

  /**
   * Resolve a public disk path to a browser URL when the file exists.
   * Maps legacy /images/... paths to /new-design/images/... when needed.
   */
  public static function publicAssetUrl(string $path): ?string
  {
    $path = ltrim($path, '/');
    if ($path === '' || str_contains($path, '..')) {
      return null;
    }

    if (! is_file(public_path($path)) && str_starts_with($path, 'images/')) {
      $alt = 'new-design/'.$path;
      if (is_file(public_path($alt))) {
        $path = $alt;
      }
    }

    if (! is_file(public_path($path))) {
      return null;
    }

    return self::encodeUrlPath(asset($path));
  }

  public static function safeStorageUrl(?string $path): ?string
  {
    if (!$path) {
      return null;
    }

    $candidateInfo = self::resolveStorageCandidate($path);
    if (!($candidateInfo['found'] ?? false)) {
      return null;
    }
    $selected = $candidateInfo['path'];
    $literalPercent = $candidateInfo['literal_percent'];

    try {
      $url = Storage::url($selected);
    } catch (\Throwable $e) {
      return null;
    }

    return $literalPercent
      ? self::encodeUrlPathLiteralPercent($url)
      : self::encodeUrlPath($url);
  }

  /**
   * Mevcut isteğin tam URL’sini path’te UTF-8 (IRI) gösterir; tarayıcının gönderdiği %D9%85… biçimini okunabilir Arapça segmentlere çevirir.
   * Canonical / og:url / paylaşım metni için url()->current() yerine kullanılabilir (sorgu dizesi korunur).
   */
  public static function currentUrlIri(?Request $request = null): string
  {
    $r = $request ?? request();
    $base = $r->getSchemeAndHttpHost().$r->getBaseUrl();
    $path = self::decodePathInfoToIriSegments($r->getPathInfo());
    $qs = $r->getQueryString();
    $uri = $base.$path;
    if ($qs !== null && $qs !== '') {
      $uri .= '?'.$qs;
    }

    return rtrim(preg_replace('/\?.*/', '', $uri), '/').(($qs !== null && $qs !== '') ? '?'.$qs : '');
  }

  private static function decodePathInfoToIriSegments(string $pathInfo): string
  {
    if ($pathInfo === '' || $pathInfo === '/') {
      return '/';
    }
    $segments = explode('/', $pathInfo);
    $decoded = array_map(static function (string $segment): string {
      return $segment === '' ? '' : rawurldecode($segment);
    }, $segments);

    return implode('/', $decoded);
  }

  private static function encodeUrlPath(string $url): string
  {
    $prefix = '';
    $path = $url;
    $query = '';
    $fragment = '';

    if (preg_match('#^(?:[a-z][a-z0-9+.-]*:)?//[^/]*#i', $url, $matches)) {
      $prefix = $matches[0];
      $path = substr($url, strlen($prefix));
    }

    if (str_contains($path, '#')) {
      [$path, $fragment] = explode('#', $path, 2);
    }

    if (str_contains($path, '?')) {
      [$path, $query] = explode('?', $path, 2);
    }

    $decodedPath = rawurldecode($path);
    $encodedPath = implode('/', array_map('rawurlencode', explode('/', $decodedPath)));

    return $prefix.$encodedPath
      .($query !== '' ? '?'.$query : '')
      .($fragment !== '' ? '#'.$fragment : '');
  }

  private static function encodeUrlPathLiteralPercent(string $url): string
  {
    $prefix = '';
    $path = $url;
    $query = '';
    $fragment = '';

    if (preg_match('#^(?:[a-z][a-z0-9+.-]*:)?//[^/]*#i', $url, $matches)) {
      $prefix = $matches[0];
      $path = substr($url, strlen($prefix));
    }

    if (str_contains($path, '#')) {
      [$path, $fragment] = explode('#', $path, 2);
    }

    if (str_contains($path, '?')) {
      [$path, $query] = explode('?', $path, 2);
    }

    $encodedPath = str_replace('%', '%25', $path);

    return $prefix.$encodedPath
      .($query !== '' ? '?'.$query : '')
      .($fragment !== '' ? '#'.$fragment : '');
  }

  public static function normalizeTurkishPath(string $path): string
  {
    $map = [
      'ı' => 'i',
      'İ' => 'I',
      'ş' => 's',
      'Ş' => 'S',
      'ğ' => 'g',
      'Ğ' => 'G',
      'ü' => 'u',
      'Ü' => 'U',
      'ö' => 'o',
      'Ö' => 'O',
      'ç' => 'c',
      'Ç' => 'C',
    ];

    return strtr($path, $map);
  }

  /**
   * Build a YouTube iframe embed URL with autoplay (requires mute for browser policy).
   * Accepts embed, watch, youtu.be, shorts, live URLs; preserves nocookie vs regular host and existing query (e.g. start=, list=).
   * Adds modestbranding, rel=0, controls=0 to reduce title/channel chrome (subject to YouTube’s current player).
   */
  public static function youtubeIframeSrc(?string $url, bool $forAutoplayEmbed = false): string
  {
    if ($url === null) {
      return '';
    }
    $trim = trim($url);
    if ($trim === '') {
      return '';
    }
    $decoded = html_entity_decode($trim, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (! preg_match('#(?:youtube(-nocookie)?\.com|m\.youtube\.com|youtu\.be)#i', $decoded)) {
      return $trim;
    }
    $id = self::extractYouTubeVideoId($decoded);
    if ($id === null || $id === '') {
      return $trim;
    }
    $useNoCookie = (bool) preg_match('#youtube-nocookie\.com#i', $decoded);
    $base = $useNoCookie
      ? 'https://www.youtube-nocookie.com/embed/'
      : 'https://www.youtube.com/embed/';
    $query = [];
    $q = parse_url($decoded, PHP_URL_QUERY);
    if (is_string($q) && $q !== '') {
      parse_str($q, $parsed);
      if (is_array($parsed)) {
        foreach ($parsed as $k => $v) {
          $query[$k] = $v;
        }
      }
    }
    $query['autoplay'] = '1';
    $query['mute'] = '1';
    $query['playsinline'] = '1';
    $query['modestbranding'] = '1';
    $query['rel'] = '0';
    $query['controls'] = '0';
    if ($forAutoplayEmbed) {
      $query['loop'] = '1';
      $query['playlist'] = $id;
    }
    unset($query['v']);

    return $base.rawurlencode($id).'?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
  }

  /**
   * Rewrite iframe src attributes pointing at YouTube to include autoplay & mute.
   */
  public static function rewriteYouTubeIframeSrcInHtml(?string $html): ?string
  {
    if ($html === null || $html === '') {
      return $html;
    }

    $out = preg_replace_callback(
      '#(<iframe\b[^>]*\bsrc\s*=\s*)(["\'])([^"\']*)\2#i',
      static function (array $m): string {
        $srcRaw = $m[3] ?? '';
        $src = html_entity_decode($srcRaw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $new = self::youtubeIframeSrc($src);
        if ($new === $src) {
          return $m[0];
        }

        return $m[1].$m[2].htmlspecialchars($new, ENT_QUOTES | ENT_HTML5, 'UTF-8').$m[2];
      },
      $html
    );

    return is_string($out) ? $out : $html;
  }

  /**
   * Autoplay + muted embed iframe (hero / original site behaviour).
   */
  public static function youtubeEmbedIframeMarkup(?string $url, string $title = '', bool $eagerLoad = false): string
  {
    $src = self::youtubeIframeSrc($url, $eagerLoad);
    if ($src === '') {
      return '';
    }
    $safeSrc = htmlspecialchars($src, ENT_QUOTES, 'UTF-8');
    $safeTitle = htmlspecialchars($title !== '' ? $title : 'YouTube', ENT_QUOTES, 'UTF-8');
    $loading = $eagerLoad ? 'eager' : 'lazy';
    $autoplayAttr = $eagerLoad ? ' data-yt-autoplay="1" class="yt-embed-autoplay"' : '';

    return '<iframe src="'.$safeSrc.'" title="'.$safeTitle.'"'.$autoplayAttr
      .' style="position:absolute;top:0;left:0;width:100%;height:100%;border:0" '
      .'allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" '
      .'allowfullscreen loading="'.$loading.'" referrerpolicy="strict-origin-when-cross-origin"></iframe>';
  }

  /**
   * Click-to-play placeholder (no YouTube JS until the user activates).
   */
  public static function youtubeFacadeMarkup(?string $url, string $title = '', string $extraClass = ''): string
  {
    $videoId = self::youtubeVideoId($url);
    if ($videoId === null || $videoId === '') {
      return '';
    }
    $embedSrc = self::youtubeIframeSrc($url);
    if ($embedSrc === '') {
      return '';
    }
    $playLabel = htmlspecialchars($title !== '' ? $title : 'YouTube', ENT_QUOTES, 'UTF-8');
    $class = trim('yt-facade '.$extraClass);
    $classAttr = $class !== '' ? ' class="'.htmlspecialchars($class, ENT_QUOTES, 'UTF-8').'"' : '';
    $thumb = 'https://i.ytimg.com/vi/'.rawurlencode($videoId).'/hqdefault.jpg';

    return '<div'.$classAttr.' data-yt-src="'.htmlspecialchars($embedSrc, ENT_QUOTES, 'UTF-8').'">'
      .'<img class="yt-facade__thumb" src="'.htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8').'" alt="'.$playLabel.'" width="480" height="360" loading="lazy" decoding="async">'
      .'<button type="button" class="yt-facade__play" aria-label="'.$playLabel.'">'
      .'<span class="yt-facade__play-icon" aria-hidden="true"></span>'
      .'</button></div>';
  }

  /**
   * Replace YouTube iframes in CMS HTML with facades (avoids ~500 KiB unused player JS on load).
   */
  public static function replaceYouTubeIframesWithFacadeInHtml(?string $html): ?string
  {
    if ($html === null || $html === '') {
      return $html;
    }

    $out = preg_replace_callback(
      '#<iframe\b([^>]*)\bsrc\s*=\s*(["\'])([^"\']*)\2([^>]*)(?:>\s*</iframe>|\s*/>)#is',
      static function (array $m): string {
        $src = html_entity_decode($m[3] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (! preg_match('#(?:youtube(-nocookie)?\.com|m\.youtube\.com|youtu\.be)#i', $src)) {
          return $m[0];
        }
        $attrs = ($m[1] ?? '').($m[4] ?? '');
        if (preg_match('#\bdata-yt-autoplay\s*=\s*["\']1["\']#i', $attrs)
          || preg_match('#\byt-embed-autoplay\b#i', $attrs)) {
          return $m[0];
        }
        $title = '';
        if (preg_match('#\btitle\s*=\s*(["\'])(.*?)\1#is', $attrs, $tm)) {
          $title = html_entity_decode($tm[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $facade = self::youtubeFacadeMarkup($src, $title);

        return $facade !== '' ? $facade : $m[0];
      },
      $html
    );

    return is_string($out) ? $out : $html;
  }

  public static function youtubeVideoId(?string $url): ?string
  {
    if ($url === null) {
      return null;
    }
    $trim = trim($url);
    if ($trim === '') {
      return null;
    }

    return self::extractYouTubeVideoId(html_entity_decode($trim, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
  }

  private static function extractYouTubeVideoId(string $url): ?string
  {
    if (preg_match('#[?&]v=([a-zA-Z0-9_-]{6,32})#', $url, $m)) {
      return $m[1];
    }
    if (preg_match('#youtu\.be/([a-zA-Z0-9_-]{6,32})#i', $url, $m)) {
      return $m[1];
    }
    if (preg_match('#(?:m\.)?youtube(?:-nocookie)?\.com/embed/([a-zA-Z0-9_-]{6,32})#i', $url, $m)) {
      return $m[1];
    }
    if (preg_match('#youtube\.com/shorts/([a-zA-Z0-9_-]{6,32})#i', $url, $m)) {
      return $m[1];
    }
    if (preg_match('#youtube\.com/live/([a-zA-Z0-9_-]{6,32})#i', $url, $m)) {
      return $m[1];
    }

    return null;
  }

  public static function rewriteStorageUrlsInHtml(?string $html): ?string
  {
    if (!$html) {
      return $html;
    }

    $rewritten = preg_replace_callback(
      '#(?:(?:https?:)?//[^"\'\s)]+)?(/storage/[^"\'\s)]+)#i',
      function ($matches) use ($html) {
        $pathWithQuery = $matches[1][0] ?? '';
        $pathOffset = $matches[1][1] ?? 0;
        if ($pathWithQuery === '') {
          return $matches[0][0];
        }

        // Do not rewrite /storage/ inside responsive /img/{w}x{h}/storage/... URLs.
        $snippetStart = max(0, $pathOffset - 64);
        $snippet = substr($html, $snippetStart, min(96, strlen($html) - $snippetStart));
        if (preg_match('#/img/\d+x\d+/#', $snippet)) {
          return $matches[0][0];
        }

        $path = $pathWithQuery;
        $query = '';
        $fragment = '';

        if (str_contains($path, '#')) {
          [$path, $fragment] = explode('#', $path, 2);
        }

        if (str_contains($path, '?')) {
          [$path, $query] = explode('?', $path, 2);
        }

        $safe = self::safeStorageUrl($path);
        if (!$safe) {
          return $matches[0][0];
        }

        if ($query !== '') {
          $safe .= '?'.$query;
        }

        if ($fragment !== '') {
          $safe .= '#'.$fragment;
        }

        return $safe;
      },
      $html,
      -1,
      $count,
      PREG_OFFSET_CAPTURE
    );

    $rewritten = preg_replace_callback(
      '/\b(src|data-src|href|poster)\s*=\s*(["\'])(.*?)\2/i',
      function ($matches) {
        $value = html_entity_decode($matches[3] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (
          $value === ''
          || (
            stripos($value, '/storage/') === false
            && stripos($value, '/images/') === false
            && stripos($value, '/assets/') === false
            && stripos($value, '/uploads/') === false
            && stripos($value, '/new-design/') === false
          )
        ) {
          return $matches[0];
        }

        // Keep /img/{w}x{h}/ responsive URLs from resizedImageUrl (do not collapse to full /assets/).
        if (preg_match('#/img/\d+x\d+/#i', $value)) {
          return $matches[0];
        }

        $prefixes = ['/storage/', '/images/', '/assets/', '/uploads/', '/new-design/'];
        $pos = null;
        foreach ($prefixes as $prefix) {
          $prefixPos = stripos($value, $prefix);
          if ($prefixPos !== false && ($pos === null || $prefixPos < $pos)) {
            $pos = $prefixPos;
          }
        }

        if ($pos === null) {
          return $matches[0];
        }

        $pathWithQuery = substr($value, $pos);
        $path = $pathWithQuery;
        $query = '';
        $fragment = '';

        if (str_contains($path, '#')) {
          [$path, $fragment] = explode('#', $path, 2);
        }

        if (str_contains($path, '?')) {
          [$path, $query] = explode('?', $path, 2);
        }

        if ($path === '' || str_ends_with($path, '/')) {
          return $matches[0];
        }

        if (str_starts_with($path, '/storage/')) {
          $safe = self::safeStorageUrl($path);
        } elseif (str_starts_with($path, '/new-design/')) {
          $safe = self::publicAssetUrl(ltrim($path, '/'));
        } else {
          $safe = self::safePublicAssetUrl($path);
        }
        if (!$safe) {
          return $matches[0];
        }

        if (in_array(strtolower($matches[1]), ['src', 'data-src'], true)) {
          $optimized = self::resizedImageUrl($safe, 1200, 0);
          if ($optimized) {
            $safe = $optimized;
          }
        }

        if ($query !== '') {
          $safe .= '?'.$query;
        }

        if ($fragment !== '') {
          $safe .= '#'.$fragment;
        }

        return $matches[1].'='.$matches[2].$safe.$matches[2];
      },
      $rewritten
    );

    return self::ensureImageDimensionsInHtml($rewritten);
  }

  /**
   * Add missing width/height attributes for local images to reduce CLS.
   */
  public static function ensureImageDimensionsInHtml(?string $html): ?string
  {
    if (!$html) {
      return $html;
    }

    return preg_replace_callback(
      '/<img\b[^>]*>/i',
      function ($matches) {
        $tag = $matches[0];
        if (preg_match('/\bwidth\s*=/i', $tag) && preg_match('/\bheight\s*=/i', $tag)) {
          return $tag;
        }

        if (!preg_match('/\bsrc\s*=\s*(["\'])(.*?)\1/i', $tag, $srcMatch)) {
          if (!preg_match('/\bdata-src\s*=\s*(["\'])(.*?)\1/i', $tag, $srcMatch)) {
            return $tag;
          }
        }

        $src = html_entity_decode($srcMatch[2] ?? '', ENT_QUOTES);
        if ($src === '' || str_starts_with($src, 'data:') || str_starts_with($src, 'blob:')) {
          return $tag;
        }

        if (
          !str_contains($src, '/storage/')
          && !str_contains($src, '/uploads/')
          && !str_contains($src, '/img/')
          && !str_contains($src, '/assets/')
        ) {
          return $tag;
        }

        $dimensions = self::imageDimensions($src);
        if (!$dimensions || !isset($dimensions['width'], $dimensions['height'])) {
          return $tag;
        }

        $insert = '';
        if (!preg_match('/\bwidth\s*=/i', $tag)) {
          $insert .= ' width="'.(int) $dimensions['width'].'"';
        }
        if (!preg_match('/\bheight\s*=/i', $tag)) {
          $insert .= ' height="'.(int) $dimensions['height'].'"';
        }

        if ($insert === '') {
          return $tag;
        }

        return preg_replace('/\s*\/?>$/', $insert.'$0', $tag);
      },
      $html
    );
  }

  public static function resolveStoragePathForDisk(string $path): ?string
  {
    $candidateInfo = self::resolveStorageCandidate($path);
    return $candidateInfo['found'] ? $candidateInfo['path'] : null;
  }

  private static function resolveStorageCandidate(string $path): array
  {
    $literalPercent = false;
    $found = false;
    $path = ltrim($path, '/');

    // "img/1400x0/storage/..." bir dosya yolu degil, anlik boyutlandirma
    // rotasidir. Onek soyulmazsa hicbir aday eslesmiyor ve cozumleme
    // 33.000+ dosyalik uploads agacinda global aramaya dusuyor: tek cagri
    // 636 ms. Hero gorseli olan her sayfa bu bedeli HER istekte oduyordu.
    if (preg_match('#^img/\d+x\d+/(.+)$#', $path, $m)) {
      $path = $m[1];
    }

    if (str_starts_with($path, 'storage/')) {
      $path = ltrim(substr($path, strlen('storage/')), '/');
    }
    if (str_starts_with($path, 'public/')) {
      $path = ltrim(substr($path, strlen('public/')), '/');
    }

    $decodedPath = rawurldecode($path);
    $sanitizedDecodedPath = self::sanitizeStoragePath($decodedPath);
    $encodedPath = implode('/', array_map('rawurlencode', explode('/', $decodedPath)));
    $sanitizedEncodedPath = implode('/', array_map('rawurlencode', explode('/', $sanitizedDecodedPath)));
    $normalizedPath = self::normalizeTurkishPath($decodedPath);
    $normalizedSanitizedPath = self::normalizeTurkishPath($sanitizedDecodedPath);
    $normalizedEncodedPath = implode('/', array_map('rawurlencode', explode('/', $normalizedPath)));
    $normalizedSanitizedEncodedPath = implode('/', array_map('rawurlencode', explode('/', $normalizedSanitizedPath)));
    $entityDecodedPath = html_entity_decode($decodedPath, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $sanitizedEntityDecodedPath = self::sanitizeStoragePath($entityDecodedPath);
    $entityDecodedEncodedPath = implode('/', array_map('rawurlencode', explode('/', $entityDecodedPath)));
    $sanitizedEntityDecodedEncodedPath = implode('/', array_map('rawurlencode', explode('/', $sanitizedEntityDecodedPath)));
    $normalizedEntityDecodedPath = self::normalizeTurkishPath($entityDecodedPath);
    $normalizedSanitizedEntityDecodedPath = self::normalizeTurkishPath($sanitizedEntityDecodedPath);
    $normalizedEntityDecodedEncodedPath = implode('/', array_map('rawurlencode', explode('/', $normalizedEntityDecodedPath)));
    $normalizedSanitizedEntityDecodedEncodedPath = implode('/', array_map('rawurlencode', explode('/', $normalizedSanitizedEntityDecodedPath)));
    $disk = Storage::disk('public');
    $candidates = array_values(array_unique([
      $path,
      $decodedPath,
      $sanitizedDecodedPath,
      $encodedPath,
      $sanitizedEncodedPath,
      $normalizedPath,
      $normalizedSanitizedPath,
      $normalizedEncodedPath,
      $normalizedSanitizedEncodedPath,
      $entityDecodedPath,
      $sanitizedEntityDecodedPath,
      $entityDecodedEncodedPath,
      $sanitizedEntityDecodedEncodedPath,
      $normalizedEntityDecodedPath,
      $normalizedSanitizedEntityDecodedPath,
      $normalizedEntityDecodedEncodedPath,
      $normalizedSanitizedEntityDecodedEncodedPath,
    ]));
    $selected = $path;

    foreach ($candidates as $candidate) {
      if ($candidate === '') {
        continue;
      }
      try {
        if ($disk->exists($candidate)) {
          $selected = $candidate;
          $found = true;
          if ($candidate === $encodedPath && $decodedPath !== $encodedPath) {
            $literalPercent = true;
          } elseif (str_contains($candidate, '%')) {
            $literalPercent = true;
          }
          break;
        }
      } catch (\Throwable $e) {
        // ignore storage failures
      }
    }

    if (! $found) {
      $match = self::findStorageMatchByNormalizedName($decodedPath);
      if (!$match && $entityDecodedPath !== $decodedPath) {
        $match = self::findStorageMatchByNormalizedName($entityDecodedPath);
      }
      if ($match) {
        $selected = $match;
        $found = true;
        if (str_contains($match, '%')) {
          $literalPercent = true;
        }
      }
    }

    return [
      'path' => $selected,
      'literal_percent' => $literalPercent,
      'found' => $found,
    ];
  }

  private static function findStorageMatchByNormalizedName(string $path): ?string
  {
    $path = ltrim($path, '/');
    if ($path === '' || str_contains($path, '..')) {
      return null;
    }

    $dir = trim(str_replace('\\', '/', dirname($path)), '/');
    $filename = basename($path);
    if ($filename === '' || $filename === '.' || $filename === '..') {
      return null;
    }

    static $dirCache = [];
    if (!array_key_exists($dir, $dirCache)) {
      $map = [];
      try {
        $files = Storage::disk('public')->files($dir);
      } catch (\Throwable $e) {
        $files = [];
      }
      foreach ($files as $file) {
        $base = basename($file);
        $key = self::normalizeFilenameForLookup($base);
        if ($key !== '' && !isset($map[$key])) {
          $map[$key] = $file;
        }
      }
      $dirCache[$dir] = $map;
    }

    $lookup = self::normalizeFilenameForLookup($filename);
    if (isset($dirCache[$dir][$lookup])) {
      return $dirCache[$dir][$lookup];
    }

    $globalMatch = self::findStorageMatchInUploads($lookup);
    if ($globalMatch) {
      return $globalMatch;
    }

    $globalDiskMatch = self::findStorageMatchInPublicDisk($lookup);
    if ($globalDiskMatch) {
      return $globalDiskMatch;
    }

    $globalDiskFuzzyMatch = self::findStorageFuzzyMatchInPublicDisk($lookup);
    if ($globalDiskFuzzyMatch) {
      return $globalDiskFuzzyMatch;
    }

    return self::findStorageFuzzyMatchInUploads($lookup);
  }

  private static function normalizeFilenameForLookup(string $filename): string
  {
    $filename = self::sanitizeStorageFilename($filename);
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $basename = pathinfo($filename, PATHINFO_FILENAME);
    $slug = Str::slug($basename, '-');
    if ($slug === '') {
      $slug = strtolower(self::normalizeTurkishPath($basename));
      $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug);
      $slug = trim($slug, '-');
    }

    return $extension !== '' ? $slug.'.'.$extension : $slug;
  }

  private static function sanitizeStorageFilename(string $filename): string
  {
    $filename = trim($filename);
    if ($filename === '') {
      return $filename;
    }

    // Remove duplicate suffix like " (1)" before extension or at end.
    $filename = preg_replace('/\s+\(\d+\)(?=\.[^.]+$)/', '', $filename);
    $filename = preg_replace('/\s+\(\d+\)$/', '', $filename);

    // Fix double-extension cases like ".svg.jpg" or ".svg (1).jpg".
    $filename = preg_replace(
      '/\.(svg|png|jpe?g|webp|gif)\s*(?:\(\d+\))?\.(?:jpe?g|png|webp|gif)$/i',
      '.$1',
      $filename
    );

    // Fix malformed editor/source values like "seo.svg Hizmeti ... .jpg".
    // Removes an accidental embedded extension token before the real final extension.
    $filename = preg_replace(
      '/\.(svg|png|jpe?g|webp|gif)\s+(?=[^\/]+\.(?:svg|png|jpe?g|webp|gif)$)/i',
      ' ',
      $filename
    );

    // Collapse repeated whitespace after cleanup.
    $filename = preg_replace('/\s+/u', ' ', $filename);
    $filename = trim($filename);

    return $filename;
  }

  private static function sanitizeStoragePath(string $path): string
  {
    $path = ltrim($path, '/');
    if ($path === '') {
      return $path;
    }

    $dir = trim(str_replace('\\', '/', dirname($path)), '/');
    $filename = basename($path);
    $sanitizedFilename = self::sanitizeStorageFilename($filename);

    if ($dir === '' || $dir === '.') {
      return $sanitizedFilename;
    }

    return $dir.'/'.$sanitizedFilename;
  }

  private static function findStorageMatchInUploads(string $lookup): ?string
  {
    if ($lookup === '') {
      return null;
    }

    $uploadsIndex = self::getUploadsIndex();
    return $uploadsIndex[$lookup] ?? null;
  }

  private static function findStorageFuzzyMatchInUploads(string $lookup): ?string
  {
    if ($lookup === '') {
      return null;
    }

    static $fuzzyCache = [];
    if (array_key_exists($lookup, $fuzzyCache)) {
      return $fuzzyCache[$lookup];
    }

    $uploadsIndex = self::getUploadsIndex();
    if (!$uploadsIndex) {
      $fuzzyCache[$lookup] = null;
      return null;
    }

    $lookupExt = strtolower(pathinfo($lookup, PATHINFO_EXTENSION));
    $lookupBase = pathinfo($lookup, PATHINFO_FILENAME);
    if ($lookupBase === '') {
      $fuzzyCache[$lookup] = null;
      return null;
    }

    $len = strlen($lookupBase);
    $threshold = max(3, (int) floor($len * 0.12));
    $threshold = min($threshold, 6);

    $bestKey = null;
    $bestDistance = null;
    $bestCount = 0;

    foreach ($uploadsIndex as $key => $file) {
      if ($lookupExt && strtolower(pathinfo($key, PATHINFO_EXTENSION)) !== $lookupExt) {
        continue;
      }

      $candidateBase = pathinfo($key, PATHINFO_FILENAME);
      if ($candidateBase === '') {
        continue;
      }

      $distance = levenshtein($lookupBase, $candidateBase);
      if ($distance > $threshold) {
        continue;
      }

      if ($bestDistance === null || $distance < $bestDistance) {
        $bestKey = $key;
        $bestDistance = $distance;
        $bestCount = 1;
      } elseif ($distance === $bestDistance) {
        $bestCount++;
      }
    }

    if ($bestKey && $bestCount === 1) {
      $fuzzyCache[$lookup] = $uploadsIndex[$bestKey] ?? null;
      return $fuzzyCache[$lookup];
    }

    $fuzzyCache[$lookup] = null;
    return null;
  }

  private static function findStorageFuzzyMatchInPublicDisk(string $lookup): ?string
  {
    if ($lookup === '') {
      return null;
    }

    static $fuzzyCache = [];
    if (array_key_exists($lookup, $fuzzyCache)) {
      return $fuzzyCache[$lookup];
    }

    $publicIndex = self::getPublicDiskIndex();
    if (!$publicIndex) {
      $fuzzyCache[$lookup] = null;
      return null;
    }

    $lookupExt = strtolower(pathinfo($lookup, PATHINFO_EXTENSION));
    $lookupBase = pathinfo($lookup, PATHINFO_FILENAME);
    if ($lookupBase === '') {
      $fuzzyCache[$lookup] = null;
      return null;
    }

    $len = strlen($lookupBase);
    $threshold = max(3, (int) floor($len * 0.12));
    $threshold = min($threshold, 8);

    $bestKey = null;
    $bestDistance = null;
    $bestCount = 0;

    foreach ($publicIndex as $key => $file) {
      if ($lookupExt && strtolower(pathinfo($key, PATHINFO_EXTENSION)) !== $lookupExt) {
        continue;
      }

      $candidateBase = pathinfo($key, PATHINFO_FILENAME);
      if ($candidateBase === '') {
        continue;
      }

      $distance = levenshtein($lookupBase, $candidateBase);
      if ($distance > $threshold) {
        continue;
      }

      if ($bestDistance === null || $distance < $bestDistance) {
        $bestKey = $key;
        $bestDistance = $distance;
        $bestCount = 1;
      } elseif ($distance === $bestDistance) {
        $bestCount++;
      }
    }

    if ($bestKey && $bestCount === 1) {
      $fuzzyCache[$lookup] = $publicIndex[$bestKey] ?? null;
      return $fuzzyCache[$lookup];
    }

    $fuzzyCache[$lookup] = null;
    return null;
  }

  private static function findStorageMatchInPublicDisk(string $lookup): ?string
  {
    if ($lookup === '') {
      return null;
    }

    $index = self::getPublicDiskIndex();
    return $index[$lookup] ?? null;
  }

  private static function getUploadsIndex(): array
  {
    static $uploadsIndex = null;
    if ($uploadsIndex !== null) {
      return $uploadsIndex;
    }

    $uploadsIndex = [];
    try {
      $files = Storage::disk('public')->allFiles('uploads');
    } catch (\Throwable $e) {
      $files = [];
    }

    foreach ($files as $file) {
      $base = basename($file);
      $key = self::normalizeFilenameForLookup($base);
      if ($key !== '' && !isset($uploadsIndex[$key])) {
        $uploadsIndex[$key] = $file;
      }
    }

    return $uploadsIndex;
  }

  private static function getPublicDiskIndex(): array
  {
    static $publicDiskIndex = null;
    if ($publicDiskIndex !== null) {
      return $publicDiskIndex;
    }

    $publicDiskIndex = [];
    try {
      $files = Storage::disk('public')->allFiles();
    } catch (\Throwable $e) {
      $files = [];
    }

    foreach ($files as $file) {
      $base = basename($file);
      $key = self::normalizeFilenameForLookup($base);
      if ($key !== '' && !isset($publicDiskIndex[$key])) {
        $publicDiskIndex[$key] = $file;
      }
    }

    return $publicDiskIndex;
  }

  public static function updatePageConfig($pageConfigs)
  {
    $demo = 'custom';
    if (isset($pageConfigs)) {
      if (count($pageConfigs) > 0) {
        foreach ($pageConfigs as $config => $val) {
          Config::set('custom.' . $demo . '.' . $config, $val);
        }
      }
    }
  }

  /**
   * Ensure Google Fonts URLs include display=swap.
   */
  public static function ensureGoogleFontsDisplaySwap(?string $content): ?string
  {
    if (!$content) {
      return $content;
    }

    return preg_replace_callback(
      '/(?:(?:https?:)?\\/\\/fonts\\.googleapis\\.com\\/css2?\\?[^"\'\\)\\s]+)/i',
      function ($matches) {
        $url = $matches[0];
        if (stripos($url, 'display=') !== false) {
          return $url;
        }
        $join = str_contains($url, '?') ? '&' : '?';
        return $url.$join.'display=swap';
      },
      $content
    );
  }

  /**
   * Remove unused preconnect/dns-prefetch hints (e.g. i.ytimg.com when thumbs load lazily).
   */
  public static function sanitizeResourceHints(?string $content): ?string
  {
    if ($content === null || $content === '') {
      return $content;
    }

    $patterns = [
      '#<link\\b[^>]*\\brel\\s*=\\s*["\']?(?:preconnect|dns-prefetch)["\']?[^>]*\\bi\\.ytimg\\.com[^>]*>\\s*#i',
      '#<link\\b[^>]*\\bi\\.ytimg\\.com[^>]*\\brel\\s*=\\s*["\']?(?:preconnect|dns-prefetch)["\']?[^>]*>\\s*#i',
    ];

    foreach ($patterns as $pattern) {
      $content = preg_replace($pattern, '', $content) ?? $content;
    }

    return $content;
  }

  /** Allow safe inline markup from CMS rich text (CKEditor) fields. */
  public static function sanitizeRichText(?string $html): string
  {
    if ($html === null || trim($html) === '') {
      return '';
    }

    return strip_tags(trim($html), '<p><br><strong><em><b><i><ul><ol><li><a>');
  }

  /**
   * Remove analytics snippets from CMS site_js (gtag/GTM/Clarity load via perf-deferred-scripts).
   */
  public static function stripDeferredAnalyticsScripts(?string $html): ?string
  {
    if ($html === null || $html === '') {
      return $html;
    }

    $patterns = [
      '#<script\\b[^>]*\\bsrc\\s*=[^>]*googletagmanager\\.com/gtag/js[^>]*>\\s*</script>#i',
      '#<script\\b[^>]*\\bsrc\\s*=[^>]*googletagmanager\\.com/gtm\\.js[^>]*>\\s*</script>#i',
      '#<script\\b[^>]*\\bsrc\\s*=[^>]*google-analytics\\.com[^>]*>\\s*</script>#i',
      '#<script\\b[^>]*\\bsrc\\s*=[^>]*clarity\\.ms/tag/[^>]*>\\s*</script>#i',
      '#<script\\b[^>]*>[\\s\\S]*?googletagmanager\\.com/gtag/js[\\s\\S]*?</script>#i',
      '#<script\\b[^>]*>[\\s\\S]*?\\bfunction\\s+gtag\\s*\\([\\s\\S]*?</script>#i',
      '#<script\\b[^>]*>[\\s\\S]*?\\bwindow\\.dataLayer\\s*=[\\s\\S]*?gtag\\s*\\([\\s\\S]*?</script>#i',
    ];

    foreach ($patterns as $pattern) {
      $html = preg_replace($pattern, '', $html) ?? $html;
    }

    return trim($html) === '' ? null : $html;
  }

  /**
   * Storage URL rewrites + YouTube iframe → click-to-play facade (PageSpeed).
   */
  public static function optimizePublicHtml(?string $html): ?string
  {
    if ($html === null || $html === '') {
      return $html;
    }

    $html = self::rewriteStorageUrlsInHtml($html);

    return self::replaceYouTubeIframesWithFacadeInHtml($html);
  }

  /**
   * Resolve image dimensions for local assets/storage URLs.
   *
   * @return array{width:int,height:int}|null
   */
  public static function imageDimensions(?string $url): ?array
  {
    if (!$url) {
      return null;
    }

    static $cache = [];
    if (array_key_exists($url, $cache)) {
      return $cache[$url];
    }

    $path = $url;
    if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $url) || str_starts_with($url, '//')) {
      $path = preg_replace('#^(?:[a-z][a-z0-9+.-]*:)?//[^/]*#i', '', $url);
      if ($path === '') {
        $path = '/';
      }
    }

    if (str_contains($path, '?')) {
      [$path] = explode('?', $path, 2);
    }

    if ($path === '') {
      $cache[$url] = null;
      return null;
    }

    $path = ltrim($path, '/');
    if ($path === '' || str_contains($path, '..')) {
      $cache[$url] = null;
      return null;
    }

    $decodedPath = rawurldecode($path);
    $encodedPath = implode('/', array_map('rawurlencode', explode('/', $decodedPath)));
    $normalizedPath = self::normalizeTurkishPath($decodedPath);
    $normalizedEncodedPath = implode('/', array_map('rawurlencode', explode('/', $normalizedPath)));
    $entityDecodedPath = html_entity_decode($decodedPath, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $entityDecodedEncodedPath = implode('/', array_map('rawurlencode', explode('/', $entityDecodedPath)));
    $normalizedEntityDecodedPath = self::normalizeTurkishPath($entityDecodedPath);
    $normalizedEntityDecodedEncodedPath = implode('/', array_map('rawurlencode', explode('/', $normalizedEntityDecodedPath)));
    $matchedPath = self::resolveStoragePathForDisk($path);
    $pathCandidates = array_values(array_unique([
      $path,
      $decodedPath,
      $encodedPath,
      $normalizedPath,
      $normalizedEncodedPath,
      $entityDecodedPath,
      $entityDecodedEncodedPath,
      $normalizedEntityDecodedPath,
      $normalizedEntityDecodedEncodedPath,
      $matchedPath,
    ]));
    $candidates = [];

    foreach ($pathCandidates as $candidatePath) {
      if ($candidatePath === '' || str_contains($candidatePath, '..')) {
        continue;
      }
      $candidates[] = public_path($candidatePath);
      $candidates[] = storage_path('app/public/'.$candidatePath);

      if (str_starts_with($candidatePath, 'storage/')) {
        $trimmed = ltrim(substr($candidatePath, strlen('storage/')), '/');
        $candidates[] = storage_path('app/public/'.$trimmed);
      }

      if (str_starts_with($candidatePath, 'public/')) {
        $trimmed = ltrim(substr($candidatePath, strlen('public/')), '/');
        $candidates[] = storage_path('app/public/'.$trimmed);
        $candidates[] = storage_path('app/'.$candidatePath);
      }

      if (str_starts_with($candidatePath, 'uploads/')) {
        $candidates[] = storage_path('app/public/'.$candidatePath);
      }
    }

    foreach (array_unique($candidates) as $candidate) {
      if (is_file($candidate)) {
        $size = @getimagesize($candidate);
        if ($size && isset($size[0], $size[1])) {
          $cache[$url] = [
            'width' => (int) $size[0],
            'height' => (int) $size[1],
          ];
          return $cache[$url];
        }
      }
    }

    $cache[$url] = null;
    return null;
  }

  public static function safePublicAssetUrl(?string $path): ?string
  {
    if (!$path) {
      return null;
    }

    $path = trim($path);
    if ($path === '') {
      return null;
    }

    $host = null;
    if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $path) || str_starts_with($path, '//')) {
      $host = parse_url($path, PHP_URL_HOST);
      $path = preg_replace('#^(?:[a-z][a-z0-9+.-]*:)?//[^/]*#i', '', $path);
      if ($path === '') {
        return null;
      }
    }

    if (!empty($host) && !self::isAllowedLocalHost($host)) {
      return null;
    }

    $query = '';
    $fragment = '';
    if (str_contains($path, '#')) {
      [$path, $fragment] = explode('#', $path, 2);
    }
    if (str_contains($path, '?')) {
      [$path, $query] = explode('?', $path, 2);
    }

    $resolved = self::resolvePublicPathForDisk($path);
    if (!$resolved) {
      return null;
    }

    $url = self::encodeUrlPath(asset($resolved));
    if ($query !== '') {
      $url .= '?'.$query;
    }
    if ($fragment !== '') {
      $url .= '#'.$fragment;
    }

    return $url;
  }

  public static function resolvePublicPathForDisk(string $path): ?string
  {
    $path = ltrim($path, '/');
    if ($path === '' || str_contains($path, '..')) {
      return null;
    }

    $allowedPrefixes = ['images/', 'assets/', 'uploads/', 'img/', 'new-design/'];
    $allowed = false;
    foreach ($allowedPrefixes as $prefix) {
      if (str_starts_with($path, $prefix)) {
        $allowed = true;
        break;
      }
    }
    if (!$allowed) {
      return null;
    }

    $decodedPath = rawurldecode($path);
    $encodedPath = implode('/', array_map('rawurlencode', explode('/', $decodedPath)));
    $normalizedPath = self::normalizeTurkishPath($decodedPath);
    $normalizedEncodedPath = implode('/', array_map('rawurlencode', explode('/', $normalizedPath)));
    $entityDecodedPath = html_entity_decode($decodedPath, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $entityDecodedEncodedPath = implode('/', array_map('rawurlencode', explode('/', $entityDecodedPath)));
    $normalizedEntityDecodedPath = self::normalizeTurkishPath($entityDecodedPath);
    $normalizedEntityDecodedEncodedPath = implode('/', array_map('rawurlencode', explode('/', $normalizedEntityDecodedPath)));

    $candidates = array_values(array_unique([
      $path,
      $decodedPath,
      $encodedPath,
      $normalizedPath,
      $normalizedEncodedPath,
      $entityDecodedPath,
      $entityDecodedEncodedPath,
      $normalizedEntityDecodedPath,
      $normalizedEntityDecodedEncodedPath,
    ]));

    foreach ($candidates as $candidate) {
      if ($candidate === '' || str_contains($candidate, '..')) {
        continue;
      }
      if (is_file(public_path($candidate))) {
        return $candidate;
      }
    }

    return self::findPublicMatchByNormalizedName($decodedPath);
  }

  private static function findPublicMatchByNormalizedName(string $path): ?string
  {
    $path = ltrim($path, '/');
    if ($path === '' || str_contains($path, '..')) {
      return null;
    }

    $dir = trim(str_replace('\\', '/', dirname($path)), '/');
    $filename = basename($path);
    if ($filename === '' || $filename === '.' || $filename === '..') {
      return null;
    }

    $absoluteDir = public_path($dir);
    if (!is_dir($absoluteDir)) {
      return null;
    }

    static $dirCache = [];
    if (!array_key_exists($dir, $dirCache)) {
      $map = [];
      try {
        $files = scandir($absoluteDir);
      } catch (\Throwable $e) {
        $files = [];
      }

      foreach ($files as $file) {
        if ($file === '.' || $file === '..') {
          continue;
        }
        $absoluteFile = $absoluteDir.DIRECTORY_SEPARATOR.$file;
        if (!is_file($absoluteFile)) {
          continue;
        }
        $key = self::normalizeFilenameForLookup($file);
        if ($key !== '' && !isset($map[$key])) {
          $relative = ($dir !== '' ? $dir.'/' : '').$file;
          $map[$key] = str_replace('\\', '/', $relative);
        }
      }

      $dirCache[$dir] = $map;
    }

    $lookup = self::normalizeFilenameForLookup($filename);
    return $dirCache[$dir][$lookup] ?? null;
  }

  private static function isAllowedLocalHost(string $host): bool
  {
    $allowedHosts = [];
    try {
      $currentHost = request()->getHost();
      if ($currentHost) {
        $allowedHosts[] = $currentHost;
      }
    } catch (\Throwable $e) {
      // ignore request host lookup failures
    }

    $appUrl = config('app.url');
    if (is_string($appUrl) && $appUrl !== '') {
      $appHost = parse_url($appUrl, PHP_URL_HOST);
      if ($appHost) {
        $allowedHosts[] = $appHost;
      }
    }

    $allowedHosts[] = 'reiskenet.com.tr';
    $allowedHosts[] = 'www.reiskenet.com.tr';

    return in_array($host, array_unique($allowedHosts), true);
  }

  /**
   * JSON-LD içeriğini HTML'de güvenle basar. Ham JSON'da geçen "</script>" veya "<" dizileri
   * tarayıcıda script etiketini erken kapatıp şemanın geri kalanını DOM'dan düşürebilir;
   * panelde textarea tam metni gösterirken ön yüzde eksik görünmesine yol açar.
   */
  public static function schemaLdJsonMarkup(?string $schema): string
  {
    if ($schema === null || trim($schema) === '') {
      return '';
    }

    $schema = trim($schema);
    $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS;

    if (preg_match('/<script\b[^>]*\btype\s*=\s*["\']application\/ld\+json["\'][^>]*>(.*)<\/script>/is', $schema, $m)) {
      $inner = trim($m[1]);
      $decoded = json_decode($inner, true);
      if (json_last_error() === JSON_ERROR_NONE) {
        return '<script type="application/ld+json">' . "\n" . json_encode($decoded, $flags) . "\n" . '</script>';
      }

      $escaped = str_ireplace('</script', '<\/script', $inner);

      return '<script type="application/ld+json">' . "\n" . $escaped . "\n" . '</script>';
    }

    $decoded = json_decode($schema, true);
    if (json_last_error() === JSON_ERROR_NONE) {
      return '<script type="application/ld+json">' . "\n" . json_encode($decoded, $flags) . "\n" . '</script>';
    }

    $escaped = str_ireplace('</script', '<\/script', $schema);

    return '<script type="application/ld+json">' . "\n" . $escaped . "\n" . '</script>';
  }

  /**
   * Plain-text order notes → safe HTML with clickable http(s) links (admin).
   */
  public static function formatOrderNotesHtml(?string $notes): string
  {
    if ($notes === null || trim($notes) === '') {
      return '';
    }
    $lines = preg_split("/\r\n|\r|\n/", $notes);
    $blocks = [];
    foreach ($lines as $line) {
      $trim = trim($line);
      if ($trim === '') {
        $blocks[] = '<div class="order-notes-gap" aria-hidden="true"></div>';
        continue;
      }
      $escaped = htmlspecialchars($trim, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
      $linked = self::linkifyEscapedLineSegment($escaped);
      if (preg_match('/^\[[^\]]+\]$/u', $trim)) {
        $blocks[] = '<div class="order-notes-block order-notes-block--banner">'.$linked.'</div>';
      } elseif (preg_match('/^\d+\.\s+/u', $trim)) {
        $blocks[] = '<div class="order-notes-block order-notes-block--product">'.$linked.'</div>';
      } elseif (preg_match('/^(?:الرابط|URL)\s*:/iu', $trim)) {
        $blocks[] = '<div class="order-notes-block order-notes-block--linkrow">'.$linked.'</div>';
      } elseif (preg_match('/^[^\n]{2,80}:\s*$/u', $trim) && stripos($trim, 'http') === false) {
        $blocks[] = '<div class="order-notes-block order-notes-block--subhead">'.$linked.'</div>';
      } else {
        $blocks[] = '<div class="order-notes-block order-notes-block--line">'.$linked.'</div>';
      }
    }

    return '<div class="order-notes">'.implode('', $blocks).'</div>';
  }

  private static function linkifyEscapedLineSegment(string $escapedLine): string
  {
    return preg_replace_callback(
      '/https?:\/\/[^\s<]+[^\s<\.,;:!?\)\]"\'»›]*/iu',
      function (array $m) {
        $chunk = $m[0];
        $hrefRaw = html_entity_decode($chunk, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $hrefRaw = rtrim($hrefRaw, '.,;:!?)\]}"\'»›');
        if (filter_var($hrefRaw, FILTER_VALIDATE_URL) === false) {
          return $chunk;
        }
        $safeHref = htmlspecialchars($hrefRaw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<a href="'.$safeHref.'" target="_blank" rel="noopener noreferrer" class="order-notes-url link-primary">'.htmlspecialchars($hrefRaw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</a>';
      },
      $escapedLine
    );
  }
}
