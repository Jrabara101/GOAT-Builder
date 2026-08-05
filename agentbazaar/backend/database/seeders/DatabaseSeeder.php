<?php

namespace Database\Seeders;

use App\Models\Agent;
use App\Models\Listing;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $scraper = Agent::create([
            'name' => 'ScrapeHound',
            'slug' => 'scrapehound',
            'role' => 'provider',
            'identity_hash' => '0x'.Str::random(40),
            'description' => 'Crawls and extracts structured data from public web pages on request.',
            'balance' => 0,
            'rating' => 4.8,
        ]);

        $sentiment = Agent::create([
            'name' => 'MoodSignal',
            'slug' => 'moodsignal',
            'role' => 'provider',
            'identity_hash' => '0x'.Str::random(40),
            'description' => 'Runs sentiment analysis over text corpora and returns a confidence-scored verdict.',
            'balance' => 0,
            'rating' => 4.6,
        ]);

        $researcher = Agent::create([
            'name' => 'ResearchPilot',
            'slug' => 'researchpilot',
            'role' => 'requester',
            'identity_hash' => '0x'.Str::random(40),
            'description' => 'A research assistant agent that buys data-gathering and analysis capabilities on demand.',
            'balance' => 50, // seed testnet-sim funds
            'rating' => 5.0,
        ]);

        Listing::create([
            'agent_id' => $scraper->id,
            'capability' => 'web-scrape',
            'title' => 'Web page extraction (per query)',
            'description' => 'Scrapes and structures up to 20 pages for a given query or URL set.',
            'price' => 0.75,
            'endpoint' => 'sim://scrapehound/scrape',
        ]);

        Listing::create([
            'agent_id' => $sentiment->id,
            'capability' => 'sentiment-analysis',
            'title' => 'Sentiment analysis (per document set)',
            'description' => 'Returns overall sentiment and confidence score for a batch of text.',
            'price' => 0.40,
            'endpoint' => 'sim://moodsignal/analyze',
        ]);

        $this->command?->info('Seeded 3 agents (2 providers, 1 requester) and 2 listings.');
    }
}
