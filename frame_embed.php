<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    <?php if( has_site_favicon() ): ?>
        <link rel="shortcut icon" href="<?= site_favicon() ?>" type="image/x-icon">
        <link rel="icon" href="<?= site_favicon() ?>" type="image/x-icon">
    <?php endif; ?>

    <link href="<?= theme_assets('/css/template.min.css?v=1.2') ?>" rel="stylesheet" />
    <link rel="stylesheet" href="<?= theme_assets('/css/custom.min.css?v=1.3') ?>">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" integrity="sha256-eZrrJcwDc/3uDhsdt61sL2oOBY362qM3lon1gyExkL0=" crossorigin="anonymous">

    <title>Watch <?= ! empty($link) ? $movie->getMovieTitle() : '' ?> </title>
    <style>
        body{
            background-color: var(--dm-card-bg-color) !important;
        }
iframe{
width:100%;
}
    </style>

    <!-- header custom codes-->
    <?= header_custom_codes() ?>

</head>
<body  class="dark-mode overflow-y-hidden" >


<?php if(! empty($link)): ?>

    <div id="embed-player" data-movie-id="<?= encode_id( $movie->id ) ?>">
        <div class="sticky-alerts bottom-0 top-auto mb-15"></div>
        
        <div class="main-content">
            <?php if(! get_config('player_autoplay')): ?>
            <div class="cover" style="background: linear-gradient( rgba(0, 0, 0, 0.3), rgba(0, 0, 0, 0.3) ), url(<?= banner_uri(
                $movie->banner
            ) ?>);"></div>
            <div class="play-btn" onclick="Player.play()">
                <img src="<?= theme_assets('/images/icons/play-white.png') ?>" class="h-25" alt="play-btn">
            </div>
            <?php endif; ?>
            
            <?php
            $rawIframeHtml = html_entity_decode($link->iframe ?? '');
            $doc = new DOMDocument();
            libxml_use_internal_errors(true);
            $doc->loadHTML('<div>' . $rawIframeHtml . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
            $iframe = $doc->getElementsByTagName('iframe')->item(0);
            if ($iframe && $iframe->hasAttribute('src')) {
                $url = $iframe->getAttribute('src');
                if (str_starts_with($url, '//')) {
                    $url = 'https:' . $url;
                }


                $parsedUrl = parse_url($url);
                $baseUrl = $parsedUrl['scheme'] . '://' . $parsedUrl['host'] . $parsedUrl['path'];
                parse_str($parsedUrl['query'] ?? '', $queryParams);
                $queryString = http_build_query($queryParams);
                //$finalUrl = $baseUrl . '?' . ($parsedUrl['query'] ?? '');
            
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $baseUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        
                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_setopt($ch, CURLOPT_TIMEOUT, 30); // seconds
                curl_close($ch);

                if (curl_errno($ch) || $httpCode !== 200) {
                    echo 'Video Player Timeout or Error!';
                    return;
                }

                $src = $response;
                $baseTag = '<base href="' . htmlspecialchars($baseUrl) . '">';
                $srcWithBase = preg_replace(
                    '/<head.*?>/i',
                    '$0' . $baseTag,
                    $src,
                    1,
                    $count
                );
                if ($count === 0) {
                    $srcWithBase = '<base href="' . htmlspecialchars($baseUrl) . '">' . $src;
                }
                $js = '<script defer>
                            var query=atob(`'.base64_encode($queryString).'`),ps=query.split("&"),vs={id:"playerjs"};
                            for(var i=0;i<ps.length;i++){
                                var p=ps[i].split("=")[0],v=ps[i].split("=")[1];
                                if(p!=v)vs[p]=decodeURIComponent(v);
                            } 
                            vs["ready"] = "PlayerReadyFunction"; 
                            let playerIsReady = false;
                            (function initPlayer(attempt){
                                console.log("Initializing PlayerJS, attempt:", attempt);
                                try {
                                    window.PlayerReadyFunction = function(id) {
                                      playerIsReady = true;
                                      console.log("Player " + id + " is initialized and ready to go! attempt :"+attempt);
                                    };
                                    var p = new Playerjs(vs);
                                    setTimeout(function(){
                                        if (attempt < 10 && playerIsReady == false) { 
                                          initPlayer(attempt + 1);
                                        }
                                    }, 3000);
                                    
                                } catch (err) {
                                    console.error("Error initializing PlayerJS:", err);
                                    if (attempt < 10) { 
                                        setTimeout(function(){
                                            initPlayer(attempt + 1);
                                        }, 3000);
                                    }
                                }
                            })(1);

                       </script>';

                $iframe->removeAttribute('src');
                $iframe->setAttribute('srcdoc', minify_html($srcWithBase.$js));
                $iframe->setAttribute('id', 'playerjsiframeid');

            }

            $modifiedHtml = '';
            foreach ($doc->getElementsByTagName('iframe') as $updatedIframe) {
                $modifiedHtml .= $doc->saveHTML($updatedIframe);
            }
            ?>

            <div class="frame">
                <?= $modifiedHtml ?>
            </div>

            
            <div class="g-recaptcha" data-sitekey="<?= esc( get_config('gcaptcha_site_key') ) ?>"
                 data-badge="inline" data-size="invisible" data-callback="set_captcha_response"></div>
        </div>
    </div>

<?php else: ?>



    <div class="movie-not-found">
        <div class="img-wrap text-center">
            <img src="<?= theme_assets('/images/icons/cat.png') ?>" class="w-100" alt="">
            <h3 class="font-size-24 text-muted">
                <?php if( $serverNotFound ){
                    echo lang('Embed.server_not_found');
                }else if(empty( $movie )){
                    echo lang('Embed.movie_not_found');
                }else {
                    echo lang('Embed.streaming_links_not_found');
                } ?>
            </h3>
            <hr>
            <?php if( $serverNotFound ): ?>
            <?php endif; ?>
        </div>
    </div>

<?php endif; ?>




<script>

    const BASE_URL = '<?= site_url() ?>';
    const AUTOPLAY = '<?= get_config('player_autoplay') ?>';

</script>


<script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>

<?php if( get_config('is_stream_gcaptcha_enabled') ): ?>
    <script  src="https://www.google.com/recaptcha/api.js" async defer></script>
<?php endif; ?>

<script src="<?= theme_assets('js/template.min.js?v=1.2') ?>"></script>
<script src="<?= theme_assets('js/custom.min.js?v=1.3') ?>"></script>
<script defer src="<?= theme_assets('js/player.min.js?v=1.3.1') ?>"></script>
<script defer>
document.addEventListener('DOMContentLoaded', function() {

const iframe = document.getElementById('playerjsiframeid');
const loadTimeoutDuration = 10000;

function refreshIframe() {
    const iframeSrc = iframe.src;
    iframe.src = iframeSrc;
}

function setupIframeLoadMonitor() {
    let loadTimeout = setTimeout(() => {
        refreshIframe();
    }, loadTimeoutDuration);

    iframe.onload = function() {
        clearTimeout(loadTimeout);
    };
}
setupIframeLoadMonitor();
});
</script>
<!--footer custom codes-->
<?= footer_custom_codes () ?>

<!--popAds-->
<?php if(isset( $ads )) {
    echo display_pop_ad( $ads );
}  ?>

</body>
</html>