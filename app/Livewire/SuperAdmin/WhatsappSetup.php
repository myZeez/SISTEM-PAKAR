<?php

namespace App\Livewire\SuperAdmin;

use Illuminate\Support\Facades\Http;
use Livewire\Component;

class WhatsappSetup extends Component
{
    public bool $gatewayRunning = false;
    public bool $connected = false;
    public ?string $qrImage = null;
    public ?string $lastQrAt = null;
    public ?string $disconnectReason = null;
    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->refreshStatus();
    }

    public function refreshStatus(): void
    {
        $baseUrl = $this->gatewayBaseUrl();

        try {
            $response = Http::timeout(4)->get($baseUrl . '/status');

            if ($response->ok()) {
                $data = $response->json();
                $this->gatewayRunning = true;
                $this->connected = (bool) ($data['ready'] ?? false);
                $this->lastQrAt = $data['lastQrAt'] ?? null;
                $this->disconnectReason = $data['lastDisconnectReason'] ?? null;
                $this->errorMessage = null;

                if (! $this->connected) {
                    $this->fetchQr($baseUrl);
                } else {
                    $this->qrImage = null;
                }
            } else {
                $this->setGatewayDown();
            }
        } catch (\Exception) {
            $this->setGatewayDown();
        }
    }

    private function fetchQr(string $baseUrl): void
    {
        try {
            $response = Http::timeout(4)->get($baseUrl . '/qr');
            if ($response->ok()) {
                $data = $response->json();
                $this->qrImage = $data['qrImage'] ?? null;
            }
        } catch (\Exception) {
            $this->qrImage = null;
        }
    }

    private function setGatewayDown(): void
    {
        $this->gatewayRunning = false;
        $this->connected = false;
        $this->qrImage = null;
        $this->errorMessage = 'Gateway tidak berjalan. Jalankan: npm run wa:gateway';
    }

    private function gatewayBaseUrl(): string
    {
        $endpoint = config('services.whatsapp.webjs_endpoint', 'http://127.0.0.1:3001/send-message');

        return rtrim(str_replace('/send-message', '', $endpoint), '/');
    }

    public function render()
    {
        return view('livewire.super-admin.whatsapp-setup');
    }
}
