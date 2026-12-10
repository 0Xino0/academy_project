<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\AcceptHeader;
use Symfony\Component\HttpFoundation\Response;

class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('api', 'api/*')) {
            return $next($request);
        }

        $previousLocale = App::getLocale();
        $locale = $this->negotiate($request->headers->get('Accept-Language'));
        App::setLocale($locale);
        $request->setLocale($locale);

        try {
            $response = $next($request);
            $response->headers->set('Content-Language', $locale);
            $response->setVary('Accept-Language', false);

            return $response;
        } finally {
            App::setLocale($previousLocale);
        }
    }

    private function negotiate(?string $header): string
    {
        foreach (AcceptHeader::fromString($header)->all() as $item) {
            if ($item->getQuality() > 0 && $item->getQuality() <= 1
                && preg_match('/^(en|fa)(?:-[a-z0-9]{1,8})*$/iD', $item->getValue(), $match)) {
                return strtolower($match[1]);
            }
        }

        return 'en';
    }
}
