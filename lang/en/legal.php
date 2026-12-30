<?php

return [

    'updated' => 'Last updated: :updated',
    'draft' => 'Draft preview. Not visible to the public until these details are filled in: :missing.',

    'periods' => [
        'years' => '{1} 1 year|[2,*] :count years',
        'months' => '{1} 1 month|[2,*] :count months',
        'days' => '{1} 1 day|[2,*] :count days',
    ],

    'blanks' => [
        'owner' => 'legal name of the owner',
        'address' => 'address',
        'contact_email' => 'contact email',
        'order_retention_years' => 'order retention period',
        'usage_retention_months' => 'usage data retention period',
        'reply_days' => 'reply time',
        'minimum_age' => 'minimum age',
        'updated_on' => 'date',
    ],

    'privacy' => [
        'title' => 'Privacy policy',
        'description' => 'What data Saffiora collects, how we use it, who we share it with and how to ask for its deletion.',
        'intro' => 'The :brand app and the saffiora.com website are operated by :owner, :address ("we"). This policy explains what data we collect when you use them and what we do with it.',
        'sections' => [
            [
                'title' => 'Data we collect',
                'items' => [
                    'Account' => 'your name, email address and password. We store the password in a hashed form that cannot be read.',
                    'Orders' => 'your name, phone number, optional second number and email, address, delivery area, any location you pin on the map, notes, the products you order, and your payment method and transfer reference if you give one.',
                    'Reviews' => 'the rating and comment you write.',
                    'Usage' => 'the pages and products you view, what you tap on the website, your cart and checkout steps, your device type, the site that referred you, and a session or visitor identifier.',
                    'Connection' => 'your IP address and browser type while you use the website, to keep your session working and secure.',
                ],
                'after' => 'The app does not ask for permission to access your phone\'s location. Neither the app nor the website shows ads.',
            ],
            [
                'title' => 'Cookies',
                'body' => 'The website uses cookies to keep your cart and session, and to count visits. The visit cookies last up to one year. We do not use advertising cookies.',
            ],
            [
                'title' => 'How we use it',
                'body' => 'We use your data to prepare and deliver your orders, manage your account, send you updates about your orders, answer your questions, and improve the app and website. We do not sell your data.',
            ],
            [
                'title' => 'Who we share it with',
                'items' => [
                    'Delivery drivers' => 'what they need to deliver your order.',
                    'Hosting provider' => 'CranL, which stores our data on servers in Saudi Arabia.',
                    'Google' => 'the app and website load fonts from Google\'s servers, which receive your IP address.',
                    'Maps' => 'the location map loads from OpenStreetMap\'s servers, which receive your IP address and the area you view.',
                    'The public' => 'published reviews appear with your name. If you delete your account, they appear as "Deleted account" instead.',
                ],
            ],
            [
                'title' => 'How long we keep it',
                'items' => [
                    'Account' => 'until you delete it or ask us to.',
                    'Orders' => ':order_period, or longer where the law requires it.',
                    'Reviews' => 'they stay published without your name after you delete your account, unless you ask us to remove them.',
                    'Usage' => ':usage_period.',
                ],
            ],
            [
                'title' => 'Your rights',
                'body' => 'You can ask to see, correct or delete your data by emailing :email. We reply within :reply_period.',
                'link' => 'delete_account',
            ],
            [
                'title' => 'Children',
                'body' => 'The app and website are not directed at children under :age.',
            ],
            [
                'title' => 'Changes and contact',
                'body' => 'We will post any changes on this page and update the date above. Contact: :email',
            ],
        ],
    ],

    'delete_account' => [
        'title' => 'Delete your account',
        'description' => 'How to delete your Saffiora account and data, in the app or by email.',
        'intro' => 'This page is for customers of the :brand app, operated by :owner. You can delete your account yourself in the app, or ask us to do it.',
        'sections' => [
            [
                'title' => 'In the app',
                'body' => 'This takes effect immediately.',
                'steps' => [
                    'Open the :brand app and sign in.',
                    'Go to Settings, then tap Delete account.',
                    'Enter your password and confirm.',
                ],
            ],
            [
                'title' => 'Without the app',
                'steps' => [
                    'Email :email from the address you registered with, so we can confirm the account is yours.',
                    'Use the subject "Delete my account".',
                    'We delete the account and confirm by email within :reply_period.',
                ],
                'email_button' => 'Email a deletion request',
            ],
            [
                'title' => 'What is deleted',
                'list' => [
                    'Your account: name, email address and password.',
                    'Your saved cart.',
                    'Your name and email address on your reviews.',
                ],
                'after' => 'Deletion is permanent and cannot be undone.',
            ],
            [
                'title' => 'What we keep',
                'items' => [
                    'Past orders' => 'we keep the records, including the name, phone number and address on them, for :order_period, or longer where the law requires it. They are no longer linked to an account.',
                    'Reviews' => 'your ratings and comments stay on the product pages under "Deleted account". To have them removed as well, email :email before you delete your account.',
                ],
                'link' => 'privacy',
            ],
        ],
        'email_subject' => 'Delete my account',
        'email_body' => 'Please delete my Saffiora account and the data linked to it. I am writing from the email address I registered with.',
    ],

];
