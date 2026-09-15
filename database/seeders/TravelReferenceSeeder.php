<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\Tag;
use Illuminate\Database\Seeder;

class TravelReferenceSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['Tokyo', 'Japan'], ['Sydney', 'Australia'], ['Brisbane', 'Australia'], ['Paris', 'France'], ['London', 'United Kingdom'], ['Singapore', 'Singapore']] as [$city,$country]) {
            Destination::firstOrCreate(compact('city', 'country'));
        }
        foreach (['Family', 'Adventure', 'Business', 'Culture', 'Food', 'Relaxation', 'Nature', 'Shopping', 'Other'] as $name) {
            Tag::firstOrCreate(compact('name'));
        }
    }
}
