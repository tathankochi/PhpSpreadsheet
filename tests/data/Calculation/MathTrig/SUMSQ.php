<?php

declare(strict_types=1);

return [
    [
        25,
        3,
        4,
    ],
    [
        39,
        5,
        2,
        1,
        3,
    ],
    [
        66,
        5,
        2,
        1,
        6,
    ],
    [
        10,
        1,
        3,
    ],
    [
        30,
        1,
        3,
        2,
        4,
    ],
    [
        83,
        3,
        5,
        7,
    ],
    [
        14,
        1,
        2,
        3,
    ],
    [14, 1, '2', 3],
    [14, 1, '=2', 3],
    [14, 1, '="2"', 3],
    'text in a cell is ignored' => [10, 1, 'X', 3],
    'empty text in a cell is ignored' => [10, 1, '', 3],
    'false in a cell is ignored' => [13, false, 2, 3],
    'true in a cell is ignored' => [5, 1, 2, true],
    'only text' => [0, 'x', 'y'],
    'error in a cell' => ['#DIV/0!', 1, '=1/0', 3],
    [5, 1, 2, null],
    [10, 1, null, 3, null],
];
