<?php

/*
 * Reference data for the P2P exchange. Everything here is editable.
 * Patterns: PCRE body without delimiters, anchored. Explorer URLs use {hash}.
 * Quantities and limits are policy defaults: review before launch.
 * Pair flag "verified" = contract found on an issuer page (or native coin). Unverified pairs are never auto-activated.
 */

return [
    // code, name, native token, icon slug, brand colour, address pattern, tx pattern, explorer, sort
    'networks' => [
        ['code' => 'BTC', 'name' => 'Bitcoin', 'native' => 'BTC', 'icon' => 'btc', 'color' => '#f7931a',
            'address' => '^(bc1[ac-hj-np-z02-9]{11,71}|[13][a-km-zA-HJ-NP-Z1-9]{25,34})$', 'tx' => '^[a-fA-F0-9]{64}$',
            'explorer' => 'https://mempool.space/tx/{hash}', 'sort' => 10],
        ['code' => 'ERC20', 'name' => 'Ethereum (ERC20)', 'native' => 'ETH', 'icon' => 'eth', 'color' => '#627eea',
            'address' => '^0x[a-fA-F0-9]{40}$', 'tx' => '^0x[a-fA-F0-9]{64}$',
            'explorer' => 'https://etherscan.io/tx/{hash}', 'sort' => 20],
        ['code' => 'TRC20', 'name' => 'Tron (TRC20)', 'native' => 'TRX', 'icon' => 'trx', 'color' => '#eb0029',
            'address' => '^T[1-9A-HJ-NP-Za-km-z]{33}$', 'tx' => '^[a-fA-F0-9]{64}$',
            'explorer' => 'https://tronscan.org/#/transaction/{hash}', 'sort' => 30],
        ['code' => 'BEP20', 'name' => 'BNB Smart Chain (BEP20)', 'native' => 'BNB', 'icon' => 'bnb', 'color' => '#f3ba2f',
            'address' => '^0x[a-fA-F0-9]{40}$', 'tx' => '^0x[a-fA-F0-9]{64}$',
            'explorer' => 'https://bscscan.com/tx/{hash}', 'sort' => 40],
        ['code' => 'SOL', 'name' => 'Solana', 'native' => 'SOL', 'icon' => 'sol', 'color' => '#9945ff',
            'address' => '^[1-9A-HJ-NP-Za-km-z]{32,44}$', 'tx' => '^[1-9A-HJ-NP-Za-km-z]{86,90}$',
            'explorer' => 'https://solscan.io/tx/{hash}', 'sort' => 50],
        ['code' => 'POLYGON', 'name' => 'Polygon', 'native' => 'POL', 'icon' => 'matic', 'color' => '#8247e5',
            'address' => '^0x[a-fA-F0-9]{40}$', 'tx' => '^0x[a-fA-F0-9]{64}$',
            'explorer' => 'https://polygonscan.com/tx/{hash}', 'sort' => 60],
        ['code' => 'BASE', 'name' => 'Base', 'native' => 'ETH', 'icon' => 'base', 'color' => '#0052ff',
            'address' => '^0x[a-fA-F0-9]{40}$', 'tx' => '^0x[a-fA-F0-9]{64}$',
            'explorer' => 'https://basescan.org/tx/{hash}', 'sort' => 70],
        ['code' => 'LTC', 'name' => 'Litecoin', 'native' => 'LTC', 'icon' => 'ltc', 'color' => '#345d9d',
            'address' => '^(ltc1[ac-hj-np-z02-9]{11,71}|[LM3][a-km-zA-HJ-NP-Z1-9]{26,33})$', 'tx' => '^[a-fA-F0-9]{64}$',
            'explorer' => 'https://blockchair.com/litecoin/transaction/{hash}', 'sort' => 80],
        ['code' => 'DOGE', 'name' => 'Dogecoin', 'native' => 'DOGE', 'icon' => 'doge', 'color' => '#c2a633',
            'address' => '^[DA9][a-km-zA-HJ-NP-Z1-9]{25,34}$', 'tx' => '^[a-fA-F0-9]{64}$',
            'explorer' => 'https://blockchair.com/dogecoin/transaction/{hash}', 'sort' => 90],
    ],

    // symbol, name, icon slug, brand colour, trade decimals, min qty, max qty per order, stablecoin?, sort
    'assets' => [
        ['symbol' => 'USDT', 'name' => 'Tether', 'icon' => 'usdt', 'color' => '#26a17b', 'decimals' => 6, 'min' => '1', 'max' => '100000', 'stable' => true, 'sort' => 10],
        ['symbol' => 'USDC', 'name' => 'USD Coin', 'icon' => 'usdc', 'color' => '#2775ca', 'decimals' => 6, 'min' => '1', 'max' => '100000', 'stable' => true, 'sort' => 20],
        ['symbol' => 'BTC', 'name' => 'Bitcoin', 'icon' => 'btc', 'color' => '#f7931a', 'decimals' => 8, 'min' => '0.0001', 'max' => '5', 'stable' => false, 'sort' => 30],
        ['symbol' => 'ETH', 'name' => 'Ethereum', 'icon' => 'eth', 'color' => '#627eea', 'decimals' => 18, 'min' => '0.002', 'max' => '100', 'stable' => false, 'sort' => 40],
        ['symbol' => 'BNB', 'name' => 'BNB', 'icon' => 'bnb', 'color' => '#f3ba2f', 'decimals' => 18, 'min' => '0.01', 'max' => '500', 'stable' => false, 'sort' => 50],
        ['symbol' => 'TRX', 'name' => 'TRON', 'icon' => 'trx', 'color' => '#eb0029', 'decimals' => 6, 'min' => '10', 'max' => '500000', 'stable' => false, 'sort' => 60],
        ['symbol' => 'SOL', 'name' => 'Solana', 'icon' => 'sol', 'color' => '#9945ff', 'decimals' => 9, 'min' => '0.05', 'max' => '2000', 'stable' => false, 'sort' => 70],
        ['symbol' => 'LTC', 'name' => 'Litecoin', 'icon' => 'ltc', 'color' => '#345d9d', 'decimals' => 8, 'min' => '0.05', 'max' => '2000', 'stable' => false, 'sort' => 80],
        ['symbol' => 'DOGE', 'name' => 'Dogecoin', 'icon' => 'doge', 'color' => '#c2a633', 'decimals' => 8, 'min' => '20', 'max' => '1000000', 'stable' => false, 'sort' => 90],
        ['symbol' => 'POL', 'name' => 'Polygon', 'icon' => 'matic', 'color' => '#8247e5', 'decimals' => 18, 'min' => '5', 'max' => '200000', 'stable' => false, 'sort' => 100],
    ],

    // asset, network, token contract (null = native coin), min confirmations, min transfer, label, verified
    'pairs' => [
        ['USDT', 'TRC20', 'TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t', 20, '1', null, true],
        ['USDT', 'ERC20', '0xdAC17F958D2ee523a2206206994597C13D831ec7', 64, '1', null, true],
        ['USDT', 'BEP20', '0x55d398326f99059fF775485246999027B3197955', 15, '1', null, false],
        ['USDT', 'POLYGON', '0xc2132D05D31c914a87C6611C10748AEb04B58e8F', 128, '1', 'USDT0', false],
        ['USDT', 'SOL', 'Es9vMFrzaCERmJfrF4H2FYD4KCoNkY11McCe8BenwNYB', 32, '1', null, false],
        ['USDC', 'BASE', '0x833589fCD6eDb6E08f4c7C32D4f71b54bdA02913', 20, '1', null, true],
        ['USDC', 'POLYGON', '0x3c499c542cEF5E3811e1192ce70d8cC03d5c3359', 128, '1', null, true],
        ['USDC', 'ERC20', '0xA0b86991c6218b36c1d19D4a2e9Eb0cE3606eB48', 64, '1', null, false],
        ['USDC', 'BEP20', '0x8AC76a51cc950d9822D68b83fE1Ad97B32Cd580d', 15, '1', 'Binance-Peg USDC', false],
        ['USDC', 'SOL', 'EPjFWdd5AufqSSqeM2qN1xzybapC8G4wEGGkZwyTDt1v', 32, '1', null, false],
        ['BTC', 'BTC', null, 3, '0.0001', null, true],
        ['ETH', 'ERC20', null, 64, '0.002', null, true],
        ['ETH', 'BASE', null, 20, '0.002', null, true],
        ['BNB', 'BEP20', null, 15, '0.01', null, true],
        ['TRX', 'TRC20', null, 20, '10', null, true],
        ['SOL', 'SOL', null, 32, '0.05', null, true],
        ['LTC', 'LTC', null, 6, '0.05', null, true],
        ['DOGE', 'DOGE', null, 40, '20', null, true],
        ['POL', 'POLYGON', null, 128, '5', null, true],
    ],
];