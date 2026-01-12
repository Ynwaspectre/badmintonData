<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <title>Badminton Match Center</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
        <style>
        body { font-family: 'Inter', sans-serif; }
        /* Hide scrollbar for chrome/safari/opera */
        .no-scrollbar::-webkit-scrollbar {
          display: none;
        }
        /* Hide scrollbar for IE, Edge and Firefox */
        .no-scrollbar {
          -ms-overflow-style: none;  /* IE and Edge */
          scrollbar-width: none;  /* Firefox */
            }
        </style>
    </head>
<body class="bg-gray-50 text-gray-800">

    <div class="container mx-auto px-4 py-6 md:py-8 max-w-5xl">
        @if($tournament)
            <!-- Tournament Header -->
            <div class="bg-white rounded-xl shadow-sm p-4 md:p-6 mb-6 md:mb-8 flex flex-col md:flex-row items-center md:items-start space-y-4 md:space-y-0 md:space-x-6">
                @if($tournament->logo_url)
                    <img src="{{ $tournament->logo_url }}" alt="{{ $tournament->name }}" class="w-20 h-20 md:w-24 md:h-24 object-contain rounded-lg bg-gray-50 p-2 border border-gray-100">
                    @else
                    <div class="w-20 h-20 md:w-24 md:h-24 bg-gray-200 rounded-lg flex items-center justify-center text-gray-400 text-xs">
                        No Logo
                    </div>
                @endif
                
                <div class="text-center md:text-left flex-1">
                    <div class="text-xs md:text-sm text-blue-600 font-semibold tracking-wide uppercase mb-1">
                        {{ $tournament->grade ?? 'Tournament' }}
                    </div>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2 leading-tight">{{ $tournament->name }}</h1>
                    <div class="flex flex-wrap justify-center md:justify-start gap-3 md:gap-4 text-xs md:text-sm text-gray-600">
                        <div class="flex items-center bg-gray-100 px-2 py-1 rounded">
                            <svg class="w-3.5 h-3.5 mr-1.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            {{ $tournament->start_date ? $tournament->start_date->format('M d') : '' }} - {{ $tournament->end_date ? $tournament->end_date->format('M d, Y') : '' }}
                        </div>
                        @if($tournament->location)
                        <div class="flex items-center bg-gray-100 px-2 py-1 rounded">
                            <svg class="w-3.5 h-3.5 mr-1.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            {{ $tournament->location }}
                        </div>
                        @endif
                        @if($tournament->prize_money)
                        <div class="flex items-center bg-gray-100 px-2 py-1 rounded">
                            <svg class="w-3.5 h-3.5 mr-1.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            ${{ number_format((float)$tournament->prize_money) }}
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Tabs Navigation -->
            <div class="mb-6 overflow-x-auto no-scrollbar -mx-4 px-4 md:mx-0 md:px-0">
                <div class="flex space-x-2 border-b border-gray-200 min-w-max">
                    @foreach($matchesGrouped as $roundName => $matches)
                        <button 
                            onclick="switchTab('{{ md5($roundName) }}')" 
                            id="tab-btn-{{ md5($roundName) }}"
                            class="tab-btn px-4 py-2 text-sm font-medium text-gray-500 border-b-2 border-transparent hover:text-gray-700 hover:border-gray-300 transition-colors duration-200 whitespace-nowrap {{ $loop->first ? 'active-tab' : '' }}">
                            {{ $roundName }}
                            <span class="ml-1.5 text-xs bg-gray-100 text-gray-600 py-0.5 px-1.5 rounded-full">{{ count($matches) }}</span>
                        </button>
                    @endforeach
                </div>
                            </div>

            <!-- Matches List -->
            <div>
                @forelse($matchesGrouped as $roundName => $matches)
                    <div id="tab-content-{{ md5($roundName) }}" class="tab-content {{ !$loop->first ? 'hidden' : '' }}">
                        <div class="grid gap-3 md:gap-4">
                            @foreach($matches as $match)
                                <div class="bg-white border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow duration-200">
                                    <!-- Header: Round & Type -->
                                    <div class="flex justify-between items-center mb-3 md:mb-4 text-xs text-gray-500 uppercase tracking-wider">
                                        <div class="flex items-center">
                                            <span class="font-bold text-blue-700 bg-blue-50 px-1.5 py-0.5 rounded mr-2">{{ $match->match_type }}</span>
                                            <span>{{ $match->round_name }}</span>
                                </div>
                                        <div class="flex items-center space-x-2">
                                            <!-- Status Badges -->
                                            @if($match->status == 3) 
                                                <!-- Walkover -->
                                                <span class="bg-yellow-100 text-yellow-800 px-1.5 py-0.5 rounded font-semibold">Walkover</span>
                                            @elseif($match->status == 2)
                                                <!-- Retired -->
                                                <span class="bg-red-100 text-red-800 px-1.5 py-0.5 rounded font-semibold">Retired</span>
                                            @endif

                                            @if($match->duration_minutes)
                                                <span class="flex items-center ml-2">
                                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                    {{ $match->duration_minutes }}m
                                                </span>
                                            @endif
                            </div>
                        </div>

                                    <!-- Match Content -->
                                    <div class="flex flex-col md:flex-row items-center justify-between relative">
                                        
                                        <!-- Player/Team A -->
                                        <div class="flex-1 w-full flex items-center justify-between md:justify-end md:space-x-4 mb-2 md:mb-0 order-1 md:order-1">
                                            <div class="text-left md:text-right flex-1">
                                                @if($match->match_type == 'MS' || $match->match_type == 'WS')
                                                    <div class="text-sm md:text-base font-medium {{ $match->winner_side == 'A' ? 'text-gray-900 font-bold' : 'text-gray-600' }}">
                                                        {{ $match->playerA->name_cn ?? 'Unknown' }}
                                                    </div>
                                                @else
                                                    <div class="text-sm md:text-base font-medium {{ $match->winner_side == 'A' ? 'text-gray-900 font-bold' : 'text-gray-600' }}">
                                                        {{ $match->teamA->player1->name_cn ?? 'P1' }} <span class="text-gray-400">/</span> {{ $match->teamA->player2->name_cn ?? 'P2' }}
                            </div>
                                                @endif
                                </div>
                                            <!-- Mobile Score A -->
                                            <div class="md:hidden font-bold text-lg {{ $match->winner_side == 'A' ? 'text-blue-600' : 'text-gray-400' }} w-8 text-center">
                                                {{ $match->score_a_sets }}
                            </div>
                        </div>

                                        <!-- Desktop Scores (Center) -->
                                        <div class="mx-4 md:mx-6 flex flex-col items-center w-full md:w-auto order-3 md:order-2 mt-2 md:mt-0 border-t md:border-t-0 border-gray-100 pt-2 md:pt-0">
                                            <div class="hidden md:flex items-center space-x-3 text-2xl font-bold text-gray-800 mb-1">
                                                <span class="{{ $match->winner_side == 'A' ? 'text-blue-600' : 'text-gray-400' }}">{{ $match->score_a_sets }}</span>
                                                <span class="text-gray-200 text-xl">:</span>
                                                <span class="{{ $match->winner_side == 'B' ? 'text-blue-600' : 'text-gray-400' }}">{{ $match->score_b_sets }}</span>
                            </div>

                                            <!-- Set Scores -->
                                            <div class="flex flex-wrap justify-center gap-x-3 gap-y-1 text-xs md:text-sm text-gray-500">
                                                @foreach($match->sets as $set)
                                                    <div class="flex space-x-0.5 bg-gray-50 px-1.5 py-0.5 rounded">
                                                        <span class="{{ $set->winner_side == 'A' ? 'font-bold text-gray-800' : '' }}">{{ $set->score_a }}</span>
                                                        <span class="text-gray-300">-</span>
                                                        <span class="{{ $set->winner_side == 'B' ? 'font-bold text-gray-800' : '' }}">{{ $set->score_b }}</span>
                                </div>
                                                @endforeach
                        </div>

                                            <!-- Status Info (Who retired/walkover) -->
                                            @if($match->status == 2 && $match->retired_side)
                                                <div class="text-[10px] text-red-500 mt-1 font-semibold border border-red-100 bg-red-50 px-1.5 rounded">
                                                    {{ $match->retired_side == 'A' ? 'Player A' : 'Player B' }} Retired
                                                </div>
                                            @elseif($match->status == 3 && $match->retired_side)
                                                <div class="text-[10px] text-yellow-600 mt-1 font-semibold border border-yellow-100 bg-yellow-50 px-1.5 rounded">
                                                    {{ $match->retired_side == 'A' ? 'Player A' : 'Player B' }} Walkover
                                                </div>
                                            @endif
                            </div>

                                        <!-- Player/Team B -->
                                        <div class="flex-1 w-full flex items-center justify-between md:justify-start md:space-x-4 order-2 md:order-3">
                                            <!-- Mobile Score B -->
                                            <div class="md:hidden font-bold text-lg {{ $match->winner_side == 'B' ? 'text-blue-600' : 'text-gray-400' }} w-8 text-center">
                                                {{ $match->score_b_sets }}
                                </div>
                                            <div class="text-right md:text-left flex-1">
                                                @if($match->match_type == 'MS' || $match->match_type == 'WS')
                                                    <div class="text-sm md:text-base font-medium {{ $match->winner_side == 'B' ? 'text-gray-900 font-bold' : 'text-gray-600' }}">
                                                        {{ $match->playerB->name_cn ?? 'Unknown' }}
                            </div>
                                                @else
                                                    <div class="text-sm md:text-base font-medium {{ $match->winner_side == 'B' ? 'text-gray-900 font-bold' : 'text-gray-600' }}">
                                                        {{ $match->teamB->player1->name_cn ?? 'P1' }} <span class="text-gray-400">/</span> {{ $match->teamB->player2->name_cn ?? 'P2' }}
                        </div>
                                                @endif
                    </div>
                </div>

                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="text-center py-12 text-gray-500 bg-white rounded-lg border border-gray-200">
                        No matches found for this tournament.
                    </div>
                @endforelse
            </div>

        @else
            <div class="flex items-center justify-center min-h-[50vh]">
                <div class="text-center">
                    <h1 class="text-2xl font-bold text-gray-800 mb-2">Welcome to Badminton Center</h1>
                    <p class="text-gray-600">No tournament data available.</p>
                </div>
            </div>
        @endif
        </div>

    <script>
        function switchTab(id) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(el => {
                el.classList.add('hidden');
            });
            
            // Show selected tab content
            document.getElementById('tab-content-' + id).classList.remove('hidden');
            
            // Update tab buttons styles
            document.querySelectorAll('.tab-btn').forEach(el => {
                el.classList.remove('text-blue-600', 'border-blue-600', 'active-tab');
                el.classList.add('text-gray-500', 'border-transparent');
            });
            
            // Highlight active button
            const btn = document.getElementById('tab-btn-' + id);
            btn.classList.remove('text-gray-500', 'border-transparent');
            btn.classList.add('text-blue-600', 'border-blue-600', 'active-tab');
        }

        // Initial setup: ensure first tab is active styled
        document.addEventListener('DOMContentLoaded', () => {
            const firstBtn = document.querySelector('.tab-btn');
            if (firstBtn) {
                firstBtn.classList.remove('text-gray-500', 'border-transparent');
                firstBtn.classList.add('text-blue-600', 'border-blue-600');
            }
        });
    </script>

    </body>
</html>
