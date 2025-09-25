<?php

// Step 1: Include the Composer autoloader
// This line loads all the libraries we installed with Composer.
require 'vendor/autoload.php';

// Step 2: Use the necessary classes from the libraries
use Telegram\Bot\Api;
use Dotenv\Dotenv;

// Step 3: Load the .env file
// This loads your secret bot token from the .env file we created.
$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Step 4: Initialize the Telegram Bot API
// This creates the main bot object using your token.
$telegram = new Api($_ENV['TELEGRAM_BOT_TOKEN']);

try {
    // Step 5: Get the incoming message from Telegram
    // When a user messages your bot, Telegram sends an "update" to your server. This line gets that update.
    $update = $telegram->getWebhookUpdate();

    // Check if the update is a message and if that message is a command (like /start or /harga)
    if ($update->isType('message') && $update->getMessage()->isType('command')) {

        // Get the important details from the message
        $message = $update->getMessage();
        $chatId = $message->getChat()->getId();
        $commandText = $message->getText();

        // Separate the command (e.g., /harga) from its argument (e.g., btc)
        $parts = explode(' ', $commandText);
        $command = strtolower(substr($parts[0], 1)); // This gets "harga" from "/harga"

        // Step 6: Use a switch to decide what to do based on the command
        switch ($command) {
            case 'start':
                // This code runs if the user sends /start
                $telegram->sendMessage([
                    'chat_id' => $chatId,
                    'text' => "Halo! 👋\n\nSaya adalah bot untuk cek harga crypto dari Indodax.\n\nGunakan perintah /harga [simbol_koin] untuk memulai.\nContoh: `/harga btc`"
                ]);
                break;

            case 'harga':
                // This code runs if the user sends /harga
                // Check if the user provided a coin symbol (e.g., /harga btc)
                if (isset($parts[1])) {
                    $coin = strtolower($parts[1]);
                    $pairId = $coin . '_idr'; // Create the pair ID, e.g., "btc_idr"
                    $apiUrl = "https://indodax.com/api/ticker/" . $pairId;

                    // Fetch the data from Indodax API
                    $response = @file_get_contents($apiUrl);

                    // If the response is FALSE, it means the coin was not found
                    if ($response === FALSE) {
                        $telegram->sendMessage(['chat_id' => $chatId, 'text' => "❌ Gagal! Koin `{$coin}` tidak ditemukan di Indodax. Pastikan simbol koin benar."]);
                    } else {
                        // If found, decode the JSON data
                        $data = json_decode($response, true);
                        $ticker = $data['ticker'];

                        // Format the numbers to be more readable (with dots as thousands separators)
                        $lastPrice = number_format($ticker['last'], 0, ',', '.');
                        $highPrice = number_format($ticker['high'], 0, ',', '.');
                        $lowPrice = number_format($ticker['low'], 0, ',', '.');

                        // Create the reply message
                        $replyText = "✅ **Harga Terkini " . strtoupper($coin) . "/IDR**\n\n"
                                   . "Harga Terakhir: **Rp " . $lastPrice . "**\n"
                                   . "Tertinggi 24 Jam: Rp " . $highPrice . "\n"
                                   . "Terendah 24 Jam: Rp " . $lowPrice;

                        // Send the reply message back to the user
                        $telegram->sendMessage([
                            'chat_id' => $chatId,
                            'text' => $replyText,
                            'parse_mode' => 'Markdown' // This allows us to use bold text (*)
                        ]);
                    }
                } else {
                    // This runs if the user just sends /harga without a coin symbol
                    $telegram->sendMessage(['chat_id' => $chatId, 'text' => "Mohon sebutkan nama koin.\nContoh: `/harga btc`"]);
                }
                break;
        }
    }
} catch (Exception $e) {
    // This part is for error handling, you can log errors here if needed
    // For now, we'll leave it empty.
}