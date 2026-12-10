{{-- Tag Google: dipasang tepat setelah <head> di setiap halaman. ID diatur di config/skm.php (GOOGLE_TAG_ID). --}}
@if ($googleTagId = config('skm.google_tag_id'))
<script async src="https://www.googletagmanager.com/gtm.js?id={{ urlencode($googleTagId) }}"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
</script>
@endif
