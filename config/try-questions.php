<?php

/*
|--------------------------------------------------------------------------
| Câu hỏi thử ở trang chủ
|--------------------------------------------------------------------------
|
| Mỗi lần mở trang chủ, một câu trong danh sách này được chọn ngẫu nhiên.
|
| - question: câu hỏi
| - story:    dữ kiện của bài toán (không bắt buộc)
| - tiles:    các ô hiển thị theo hàng, ô '?' được làm nổi bật (không bắt buộc)
| - picture:  'blocks' để hiện hình 135 ô vuông (không bắt buộc)
| - options:  bốn đáp án khác nhau, answer phải là một trong số đó
|
*/

return [
    [
        'question' => 'Có bao nhiêu ô vuông?',
        'picture' => 'blocks',
        'options' => ['108', '153', '135', '315'],
        'answer' => '135',
        'hint' => 'Bảng tím có 100 ô, mỗi thanh cam có 10 ô.',
        'retry' => 'Đếm số trăm, số chục, rồi số đơn vị.',
        'explanation' => '100 + 30 + 5 = 135',
    ],
    [
        'question' => 'Số tiếp theo là số nào?',
        'tiles' => ['2', '4', '8', '16', '?'],
        'options' => ['18', '24', '30', '32'],
        'answer' => '32',
        'hint' => 'So sánh mỗi số với số đứng ngay trước nó.',
        'retry' => 'Số sau gấp mấy lần số trước?',
        'explanation' => 'Mỗi số gấp đôi số trước: 16 × 2 = 32',
    ],
    [
        'question' => 'Số tiếp theo là số nào?',
        'tiles' => ['1', '2', '3', '5', '8', '?'],
        'options' => ['13', '11', '10', '16'],
        'answer' => '13',
        'hint' => 'Thử cộng hai số đứng cạnh nhau.',
        'retry' => '1 + 2 = 3, 2 + 3 = 5, vậy tiếp theo thì sao?',
        'explanation' => 'Mỗi số bằng tổng hai số trước: 5 + 8 = 13',
    ],
    [
        'question' => 'Số tiếp theo là số nào?',
        'tiles' => ['1', '4', '9', '16', '?'],
        'options' => ['20', '25', '23', '32'],
        'answer' => '25',
        'hint' => '1 = 1 × 1, 4 = 2 × 2.',
        'retry' => '9 = 3 × 3, 16 = 4 × 4, vậy tiếp theo thì sao?',
        'explanation' => '5 × 5 = 25',
    ],
    [
        'question' => 'Hình tiếp theo là hình nào?',
        'tiles' => ['▲', '●', '●', '■', '▲', '●', '?'],
        'options' => ['Hình tam giác', 'Hình vuông', 'Hình tròn', 'Hình ngôi sao'],
        'answer' => 'Hình tròn',
        'hint' => 'Tìm nhóm hình được lặp lại.',
        'retry' => 'Nhóm lặp lại có 4 hình, bắt đầu từ hình tam giác.',
        'explanation' => 'Nhóm lặp lại là: tam giác, tròn, tròn, vuông.',
    ],
    [
        'question' => 'Hình ● là số nào?',
        'tiles' => ['▲ + ▲ = 10', '▲ + ● = 12'],
        'options' => ['5', '6', '7', '8'],
        'answer' => '7',
        'hint' => 'Tìm số của hình ▲ trước.',
        'retry' => 'Hai hình ▲ bằng 10, vậy một hình ▲ bằng mấy?',
        'explanation' => '▲ = 5, nên ● = 12 − 5 = 7',
    ],
    [
        'question' => 'Một con mèo nặng bằng mấy con chuột?',
        'story' => 'Một con mèo nặng bằng 2 con thỏ. Một con thỏ nặng bằng 3 con chuột.',
        'options' => ['3', '5', '6', '8'],
        'answer' => '6',
        'hint' => 'Đổi từng con thỏ thành chuột.',
        'retry' => 'Mỗi con thỏ đổi được 3 con chuột, có 2 con thỏ.',
        'explanation' => '2 × 3 = 6 con chuột',
    ],
    [
        'question' => 'Bạn nào thấp nhất?',
        'story' => 'An cao hơn Bình. Chi thấp hơn Bình. Dũng cao hơn An.',
        'options' => ['An', 'Bình', 'Chi', 'Dũng'],
        'answer' => 'Chi',
        'hint' => 'Xếp các bạn thành một hàng từ cao đến thấp.',
        'retry' => 'Bạn thấp nhất không cao hơn bạn nào cả.',
        'explanation' => 'Từ cao đến thấp: Dũng, An, Bình, Chi.',
    ],
    [
        'question' => 'Ốc sên lên tới miệng giếng vào ngày thứ mấy?',
        'story' => 'Giếng sâu 5 m. Ban ngày ốc sên bò lên 3 m, ban đêm lại tụt xuống 2 m.',
        'options' => ['Ngày thứ 2', 'Ngày thứ 3', 'Ngày thứ 4', 'Ngày thứ 5'],
        'answer' => 'Ngày thứ 3',
        'hint' => 'Tính xem ốc sên ở đâu sau từng ngày.',
        'retry' => 'Khi đã lên tới miệng giếng, ốc sên không bị tụt nữa.',
        'explanation' => 'Sau 2 ngày đêm lên được 2 m, ngày thứ 3 bò thêm 3 m là 5 m.',
    ],
    [
        'question' => 'Cưa xong hết bao nhiêu phút?',
        'story' => 'Bác thợ cưa một thanh gỗ thành 4 đoạn. Mỗi lần cưa mất 2 phút.',
        'options' => ['4 phút', '6 phút', '8 phút', '10 phút'],
        'answer' => '6 phút',
        'hint' => 'Vẽ thanh gỗ ra và đếm số lần cưa.',
        'retry' => 'Cưa 1 lần được 2 đoạn, vậy 4 đoạn cần cưa mấy lần?',
        'explanation' => 'Cần cưa 3 lần: 3 × 2 = 6 phút',
    ],
    [
        'question' => 'Con vật nào không cùng nhóm?',
        'options' => ['Chim sẻ', 'Bồ câu', 'Con mèo', 'Đại bàng'],
        'answer' => 'Con mèo',
        'hint' => 'Tìm đặc điểm chung của ba con vật.',
        'retry' => 'Con vật nào không có cánh?',
        'explanation' => 'Ba con còn lại đều là chim.',
    ],
    [
        'question' => '5 năm nữa mẹ hơn Nam bao nhiêu tuổi?',
        'story' => 'Năm nay mẹ hơn Nam 25 tuổi.',
        'options' => ['20 tuổi', '25 tuổi', '30 tuổi', '35 tuổi'],
        'answer' => '25 tuổi',
        'hint' => 'Mỗi năm, cả mẹ và Nam đều thêm 1 tuổi.',
        'retry' => 'Cả hai cùng thêm 5 tuổi thì phần hơn có thay đổi không?',
        'explanation' => 'Hai người cùng thêm tuổi nên mẹ vẫn hơn Nam 25 tuổi.',
    ],
    [
        'question' => '10 ngày nữa là thứ mấy?',
        'story' => 'Hôm nay là thứ Ba.',
        'options' => ['Thứ Năm', 'Thứ Sáu', 'Thứ Bảy', 'Chủ nhật'],
        'answer' => 'Thứ Sáu',
        'hint' => 'Cứ 7 ngày lại quay về đúng thứ đó.',
        'retry' => '7 ngày nữa vẫn là thứ Ba, còn 3 ngày nữa thôi.',
        'explanation' => '10 = 7 + 3, thứ Ba thêm 3 ngày là thứ Sáu.',
    ],
    [
        'question' => 'Có tất cả bao nhiêu cái bắt tay?',
        'story' => 'Có 4 bạn gặp nhau. Hai bạn bất kỳ đều bắt tay nhau đúng một lần.',
        'options' => ['4', '6', '8', '12'],
        'answer' => '6',
        'hint' => 'Vẽ 4 chấm rồi nối từng cặp với nhau.',
        'retry' => 'Bạn thứ nhất bắt tay 3 bạn, bạn thứ hai còn mấy bạn chưa bắt tay?',
        'explanation' => '3 + 2 + 1 = 6 cái bắt tay',
    ],
    [
        'question' => 'Hàng có bao nhiêu bạn?',
        'story' => 'Lan đứng thứ 4 tính từ đầu hàng, và cũng đứng thứ 4 tính từ cuối hàng.',
        'options' => ['6 bạn', '7 bạn', '8 bạn', '9 bạn'],
        'answer' => '7 bạn',
        'hint' => 'Đếm số bạn đứng trước và đứng sau Lan.',
        'retry' => 'Trước Lan có 3 bạn, sau Lan có 3 bạn. Nhớ đếm cả Lan nhé.',
        'explanation' => '3 + 1 + 3 = 7 bạn',
    ],
];
