<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Géocode l'adresse d'un gymnase via l'API Adresse du gouvernement (gratuite, sans clé).
 */
class GeocodingService
{
    public function __construct(
        private HttpClientInterface $client,
        private LoggerInterface $logger,
    ) {
    }

    /** @return array{lat: float, lon: float}|null */
    public function geocode(string $address, string $city): ?array
    {
        try {
            $response = $this->client->request('GET', 'https://api-adresse.data.gouv.fr/search/', [
                'query' => ['q' => "$address $city", 'limit' => 1],
            ]);
            $data = $response->toArray();
            $coords = $data['features'][0]['geometry']['coordinates'] ?? null;

            return $coords ? ['lat' => $coords[1], 'lon' => $coords[0]] : null;
        } catch (ExceptionInterface $e) {
            // Couvre les erreurs réseau ET les réponses HTTP 4xx/5xx (ExceptionInterface
            // est l'interface commune à TransportException, ClientException, ServerException...).
            $this->logger->warning('Géocodage impossible pour "{address}"', ['address' => $address, 'exception' => $e]);

            return null; // ne jamais casser la page si l'API externe est indisponible
        }
    }

    /** @return array{tempMax: float, precipitationProbability: int}|null */
    public function weatherForGame(float $lat, float $lon, \DateTimeImmutable $date): ?array
    {
        try {
            $response = $this->client->request('GET', 'https://api.open-meteo.com/v1/forecast', [
                'query' => [
                    'latitude' => $lat,
                    'longitude' => $lon,
                    'daily' => 'temperature_2m_max,precipitation_probability_max',
                    'timezone' => 'Europe/Paris',
                    'start_date' => $date->format('Y-m-d'),
                    'end_date' => $date->format('Y-m-d'),
                ],
            ]);
            $data = $response->toArray();

            $tempMax = $data['daily']['temperature_2m_max'][0] ?? null;
            $precipitation = $data['daily']['precipitation_probability_max'][0] ?? null;

            return null !== $tempMax ? ['tempMax' => (float) $tempMax, 'precipitationProbability' => (int) $precipitation] : null;
        } catch (ExceptionInterface $e) {
            // Ex. Open-Meteo renvoie 400 pour une date trop éloignée dans le futur
            // (l'API forecast ne couvre qu'un horizon d'une quinzaine de jours).
            $this->logger->warning('Météo indisponible', ['exception' => $e]);

            return null;
        }
    }
}
