<?php

/*
 * The questions of the placement test (App\Support\PlacementTest), three for every level from A1 to B2. Each one is
 * [sentence with a gap, answers, index of the right one, why]. Written for this site; exactly one answer fits.
 */

return [
    'angielski' => [
        'language' => 'Angielski',
        'questions' => [
            'A1' => [
                ['This is Tom. ___ is my brother.', ['His', 'Him', 'He', 'She'], 2, 'Podmiotem zdania jest „he”; „him” to dopełnienie, a „his” znaczy „jego”.'],
                ['___ you like coffee?', ['Do', 'Are', 'Does', 'Is'], 0, 'Pytanie w Present Simple z „you” zaczyna się od „do”.'],
                ['There ___ two chairs in the kitchen.', ['is', 'are', 'have', 'be'], 1, 'Dwa krzesła to liczba mnoga, więc „there are”.'],
            ],
            'A2' => [
                ['We ___ to Dublin last summer.', ['have gone', 'go', 'gone', 'went'], 3, '„Last summer” to zamknięty czas w przeszłości, dlatego Past Simple.'],
                ['My flat is ___ than yours.', ['smaller', 'more small', 'small', 'the smallest'], 0, 'Krótki przymiotnik w porównaniu dostaje końcówkę „-er”.'],
                ['You ___ smoke here. It isn\'t allowed.', ['needn\'t', 'mustn\'t', 'don\'t have to', 'aren\'t'], 1, '„Mustn\'t” to zakaz; „don\'t have to” znaczy tylko, że nie trzeba.'],
            ],
            'B1' => [
                ['I ___ here since 2019.', ['live', 'am living', 'have lived', 'lived'], 2, 'Coś trwa od przeszłości do dziś: „since” łączy się z Present Perfect.'],
                ['If it rains, we ___ at home.', ['will stay', 'would stay', 'stayed', 'would have stayed'], 0, 'Pierwszy tryb warunkowy: po „if” czas teraźniejszy, w drugiej części „will”.'],
                ['The bridge ___ in 1894.', ['built', 'has built', 'is building', 'was built'], 3, 'Most nie buduje się sam: strona bierna, czas przeszły.'],
            ],
            'B2' => [
                ['If I had known about the delay, I ___ a later train.', ['will take', 'would have taken', 'would take', 'had taken'], 1, 'Trzeci tryb warunkowy: „had known” i „would have taken”.'],
                ['She denied ___ the letter.', ['see', 'to see', 'having seen', 'to have seen'], 2, 'Po „deny” stoi forma „-ing”, tu w wersji dla przeszłości.'],
                ['I\'d rather you ___ anyone about this yet.', ['didn\'t tell', 'not tell', 'won\'t tell', 'haven\'t told'], 0, 'Po „I\'d rather you” używa się czasu przeszłego, choć mowa o teraźniejszości.'],
            ],
        ],
    ],

    'niemiecki' => [
        'language' => 'Niemiecki',
        'questions' => [
            'A1' => [
                ['Ich ___ aus Polen.', ['kommt', 'komme', 'kommst', 'kommen'], 1, 'Przy „ich” czasownik kończy się na „-e”.'],
                ['Das ist ___ Tisch.', ['ein', 'eine', 'einen', 'einer'], 0, '„Der Tisch” jest rodzaju męskiego, a po „das ist” stoi mianownik.'],
                ['___ wohnst du?', ['Wer', 'Was', 'Woher', 'Wo'], 3, 'O miejsce zamieszkania pyta „wo”; „woher” pyta, skąd ktoś pochodzi.'],
            ],
            'A2' => [
                ['Wir ___ gestern ins Kino gegangen.', ['haben', 'hatten', 'sind', 'werden'], 2, 'Czasowniki ruchu tworzą Perfekt z „sein”.'],
                ['Ich fahre mit ___ Bus zur Arbeit.', ['dem', 'den', 'der', 'das'], 0, 'Po „mit” zawsze jest celownik: „der Bus”, „mit dem Bus”.'],
                ['Ich bleibe zu Hause, ___ ich krank bin.', ['denn', 'weil', 'deshalb', 'aber'], 1, 'Czasownik stoi na końcu, więc spójnikiem jest „weil”; po „denn” szyk byłby prosty.'],
            ],
            'B1' => [
                ['Das ist der Mann, ___ ich gestern geholfen habe.', ['den', 'der', 'dessen', 'dem'], 3, '„Helfen” łączy się z celownikiem, dlatego zaimek „dem”.'],
                ['Wenn ich mehr Zeit ___, würde ich öfter lesen.', ['hätte', 'habe', 'hatte', 'würde'], 0, 'Warunek nierealny: Konjunktiv II, czyli „hätte”.'],
                ['Ich freue mich ___ das Wochenende.', ['für', 'an', 'auf', 'zu'], 2, '„Sich freuen auf” mówi o czymś, co dopiero nadejdzie.'],
            ],
            'B2' => [
                ['Der Antrag muss bis Freitag ___.', ['einreichen', 'eingereicht werden', 'eingereicht worden', 'einzureichen'], 1, 'Strona bierna z czasownikiem modalnym: imiesłów i „werden” na końcu.'],
                ['___ des schlechten Wetters fand das Konzert statt.', ['Trotz', 'Obwohl', 'Weil', 'Damit'], 0, 'Przed rzeczownikiem w dopełniaczu stoi „trotz”; „obwohl” wprowadza całe zdanie.'],
                ['Er tut so, als ob er nichts ___.', ['wissen', 'gewusst', 'zu wissen', 'wüsste'], 3, 'Po „als ob” używa się Konjunktiv II.'],
            ],
        ],
    ],

    'hiszpanski' => [
        'language' => 'Hiszpański',
        'questions' => [
            'A1' => [
                ['Yo ___ estudiante.', ['estoy', 'es', 'soy', 'eres'], 2, 'Zawód i zajęcie podaje się z „ser”: „yo soy”.'],
                ['¿Dónde ___ el baño?', ['está', 'es', 'hay', 'son'], 0, 'Położenie konkretnej rzeczy opisuje „estar”.'],
                ['Me ___ los gatos.', ['gusta', 'gustan', 'gusto', 'gustas'], 1, 'Koty są w liczbie mnogiej, więc „me gustan”.'],
            ],
            'A2' => [
                ['Ayer ___ a mis abuelos.', ['visito', 'visitar', 'visitaré', 'visité'], 3, '„Ayer” wskazuje zakończony dzień: pretérito indefinido.'],
                ['Este libro es para ___.', ['tú', 'ti', 'te', 'tu'], 1, 'Po przyimku „para” stoi „ti”.'],
                ['Cuando era niño, ___ en un pueblo.', ['vivía', 'vivo', 'viviré', 'vivir'], 0, 'Dawny stan albo zwyczaj opisuje pretérito imperfecto.'],
            ],
            'B1' => [
                ['Espero que ___ pronto.', ['vienes', 'venir', 'vengas', 'vendrás'], 2, 'Po „espero que” potrzebny jest subjuntivo.'],
                ['Llevo tres años ___ español.', ['estudiar', 'estudiando', 'estudiado', 'estudio'], 1, '„Llevar” z czasem trwania łączy się z gerundio.'],
                ['Si tengo tiempo, te ___ mañana.', ['llamaba', 'llamaría', 'llamara', 'llamaré'], 3, 'Warunek realny: po „si” czas teraźniejszy, dalej przyszły.'],
            ],
            'B2' => [
                ['Si lo hubiera sabido, no ___ venido.', ['habría', 'había', 'he', 'haya'], 0, 'Warunek, który się nie spełnił: „hubiera sabido” i „habría venido”.'],
                ['No creo que Marta ___ la verdad ayer.', ['dijo', 'decía', 'dijera', 'diría'], 2, 'Zaprzeczone „creo que” wymaga subjuntivo, a „ayer” czasu przeszłego.'],
                ['Sigue trabajando ___ está enfermo.', ['a pesar de', 'aunque', 'sin embargo', 'para que'], 1, '„Aunque” łączy się od razu ze zdaniem; „a pesar de” wymagałoby jeszcze „que”.'],
            ],
        ],
    ],
];
