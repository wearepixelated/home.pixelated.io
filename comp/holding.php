<?php
/* The holding page: shown instead of the app until .env has database credentials. */
http_response_code(503);
header('Retry-After: 3600');
header('Content-Type: text/html; charset=utf-8');
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex"><title>Home</title>
<link rel="icon" type="image/svg+xml" href="/assets/media/favicons/favicon.svg">
<style>:root{color-scheme:light dark}body{margin:0;min-height:100vh;display:grid;place-items:center;font:1.1rem/1.5 system-ui,sans-serif;background:Canvas;color:CanvasText}main{text-align:center;padding:1rem}img{width:5rem;height:5rem}h1{font-weight:600;margin:.5rem 0 .25rem}p{opacity:.65;margin:0}</style>
</head><body><main><img src="/assets/media/favicons/favicon.svg" alt=""><h1>Home</h1><p>Getting things ready. Back soon.</p></main></body></html>
