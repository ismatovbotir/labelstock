<?php

// Seller's help panel ("?" in the cabinet top bar). Only what sellers and buyers use: never the super admin side.
// :price, :currency, :months come from config('labelstock.subscription').
return [
    'button' => 'Help',
    'title' => 'Help',
    'tabs' => ['page' => 'This page', 'why' => 'Why LabelStock', 'terms' => 'Terms'],
    'close' => 'Close',

    'why_intro' => 'LabelStock is a wholesale marketplace for labels and everything around them. Producers, resellers and companies with leftovers list their Stock here, and business buyers find it by exact specs.',
    'why' => [
        ['t' => 'Turn surplus into money', 'p' => 'Labels that no longer fit (wrong size, a changed product, an overrun) only take up space in your Stock. Buyers here search by size, core, material and winding, so the buyer who needs exactly your batch finds it.'],
        ['t' => 'Free for labels and thermal paper', 'p' => 'Listing labels and thermal paper costs nothing. Ribbons, printers, PDAs, scanners and accessories are free for :months months from your first approved batch there, then :price :currency a month. If a month is not paid, your listings are kept and come back as soon as you pay.'],
        ['t' => 'No descriptions to write', 'p' => 'You pick values from lists; the name and the link are made for you. Labels, thermal paper and ribbons are drawn to scale from what you enter, so buyers see the size, the liner and the roll without photos.'],
        ['t' => 'Requests straight to Telegram', 'p' => 'Every buyer\'s request arrives in Telegram with the buyer\'s contacts and where it came from. Mark it in progress, agreed or cancelled; open requests remind you every 5 days so no deal is forgotten. Have a question? Just write it to the bot: it answers from LabelStock\'s help, articles and the live catalog.'],
        ['t' => 'Your own wholesale shop', 'p' => 'A verified company can connect its own Telegram bot (from @BotFather) on the Company page. The bot opens a shop with only your items and your logo: send it to your regular customers and you have a wholesale storefront without building a website. Requests from it still come to you through LabelStock.'],
        ['t' => 'A company buyers trust', 'p' => 'Your INN is checked in the state register. Buyers see "Verified company", whether you pay VAT, and your logo on your batches.'],
        ['t' => 'Ready for invoices', 'p' => 'Each batch can carry its class code (MXIK) and package code for the ESF invoice; buyers see them before they ask.'],
        ['t' => 'Box labels for your Stock', 'p' => 'Print a 58 × 40 mm label for every box of a batch: batch №, box N of M, what the box holds and a QR code to the batch page. Boxes in your Stock stay sorted, and a buyer who scans the code sees the batch. Quick sell offers get them right after sending. When a batch is approved, the bot\'s message has a "Box labels PDF" button: the file comes to your Telegram within a minute or two.'],
        ['t' => 'One label, many sellers', 'p' => 'The same label from several sellers shows as one card with every seller\'s batch, price and stock. A buyer compares in one place, and your batch is next to the others even if you listed it later.'],
    ],

    'terms' => [
        ['t' => 'Item', 'p' => 'What the label is: size, shape, material, label colour, adhesive, liner. Items are shared by all sellers. In step 1 of the form, pick an existing item ("This is it") or describe a new one.'],
        ['t' => 'Batch', 'p' => 'Your lot of an item: quantity, core, labels per roll, winding, finishing, price. A new lot is always a new batch, even of the same item. Labels come on a roll or fan-fold (folded in a stack): fan-fold has no core or winding and is counted in stacks.'],
        ['t' => 'Review', 'p' => 'New batches and changes to them are checked by LabelStock before buyers see them: draft → under review → live (or returned with a reason). Quantity, price and stock status can be changed at any time without a new review.'],
        ['t' => 'Batch life', 'p' => 'Labels and thermal paper are shown for 1 month after approval. 3 days before the end, Telegram reminds you with a "Prolong" button; prolonging needs no new review. Equipment and ribbons don\'t expire.'],
        ['t' => 'Available / Out of stock', 'p' => 'Quantity 0 means out of stock: the batch stays visible, marked "Out of stock", without the request form. Add quantity and it is available again.'],
        ['t' => 'How you sell', 'p' => 'For roll goods: by the roll, by the box, or the whole batch only. Buyers can ask only in that unit and up to what you have.'],
        ['t' => 'Price per unit', 'p' => 'Every batch has a price per unit. With packing filled in (labels per roll, rolls per box) the prices of the other units are worked out and marked ≈; you can type your own instead. Equipment has one sell price per piece; its quantity is only for information.'],
        ['t' => 'Batch № and box labels', 'p' => 'Every batch has a number (a 26-character code, e.g. 01JFX3K8Q2M7XB9ZC4T6WVN0RD). The "Box labels" button prints one 58 × 40 mm label per box with that number, the box number (3 / 12) and a QR code; print it or download the PDF. The number of boxes comes from the packing, and you can change it. A buyer who scans the QR code can send you feedback with their mobile number: it arrives in Telegram and under Quote requests, never published.'],
        ['t' => 'Request', 'p' => 'A buyer\'s request for one batch: new → in progress → agreed or cancelled. You answer the buyer directly by phone, Telegram or email.'],
        ['t' => 'MXIK and package code', 'p' => 'Tax classifier codes for the ESF invoice (tasnif.soliq.uz): 17 digits and up to 20 digits. Many categories fill them in for you; change them if your goods differ.'],
        ['t' => 'Paid period', 'p' => 'Only for paid categories: :months free months from your first approved batch there, then :price :currency a month. Labels and thermal paper never need it.'],
    ],

    'pages' => [
        'dashboard' => ['t' => 'Overview', 'p' => [
            'How many of your batches are live, in review, drafts or need changes, and the latest ones you updated.',
            'A batch returned with "Needs changes" shows the reason: fix it and send it again.',
            'Use the menu on the left: each category opens your batches in it, with the form to add a new one.',
        ]],
        'welcome' => ['t' => 'Getting started', 'p' => [
            'Fill in the Company page first: the rest of the cabinet opens after that.',
            'Then add your first batch in its category. Labels and thermal paper are free to list.',
            'Connect Telegram on the Quote requests page so buyers\' requests reach you at once.',
        ]],
        'company' => ['t' => 'Company', 'p' => [
            'INN: press "Get info" and the name, address and VAT status come from the state register. A company found there is verified at once.',
            'Contacts: buyers see your mobile phone, city and address with every batch.',
            'Brand: shown as the producer on labels, paper and ribbons where you did not pick one.',
            'Logo and your own Telegram bot are available once the company is verified. The bot gives you your own wholesale shop in Telegram.',
        ]],
        'listings' => ['t' => 'Your batches', 'p' => [
            'Change quantity and price right in the list, and switch Available / Out of stock: no review needed.',
            'Labels and thermal paper show when the batch life ends; prolong before it does.',
            'While you fill in the form on the right, the list shows your batches with the same values: update one of them instead of listing the same batch twice.',
            '🏷 Box labels: print a 58 × 40 mm label for every box of a labels, paper or ribbon batch (batch №, box N of M, what a box holds, QR code) and stick them on the boxes in your Stock.',
        ]],
        'form' => ['t' => 'Adding a batch', 'p' => [
            '1 What is it: the values that identify the goods. For labels, pick an existing item or describe a new one; the drawing on the right follows what you enter.',
            '2 Details: core, winding, finishing, producer and other batch values.',
            '3 Quantity and price: the price per unit is required; for roll goods add packing to get the other units\' prices.',
            '4 Check and send: how you sell, the name buyers will see, and how long the batch is shown. Send it for review, or save a draft.',
        ]],
        'quotes' => ['t' => 'Requests', 'p' => [
            'Each request is for one batch and shows the amount, the buyer\'s contacts and where it came from (website, LabelStock bot, your own bot).',
            'Move it to in progress, then agreed or cancelled. Open requests remind you in Telegram every 5 days.',
            'Press "Connect Telegram" once for each login: requests arrive in the chat with a button to mark them answered.',
        ]],
    ],
];
