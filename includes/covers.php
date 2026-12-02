<?php

function resolve_book_cover_url(array $book): string
{
    $cover = trim((string) ($book['cover'] ?? ''));
    if ($cover !== '') {
        return $cover;
    }

    $titleLower = mb_strtolower(trim((string) ($book['judul'] ?? '')));
    $knownCovers = [
        // Romance
        'hujan' => 'https://cdn.gramedia.com/uploads/items/img20220905_11493451.jpg',
        'the notebook' => 'https://nicholassparks.com/wp-content/uploads/2022/08/TheNotebook.jpg',
        'dilan: dia adalah dilanku tahun 1990' => 'https://static.mizanstore.com/d/img/book/cover/covRN-145.jpg',
        'dear eleanor' => 'https://images-fe.ssl-images-amazon.com/images/I/61xVaWPAHxL._AC_UL600_SR600,600_.jpg',
        'norwegian wood' => 'https://m.media-amazon.com/images/I/81zqVhvbHbL.jpg',
        'red, white & royal blue' => 'https://ik.imagekit.io/panmac/tr:f-auto,di-placeholder_portrait_aMjPtD9YZ.jpg,w-1200/edition/9781037426322.jpg',
        'beach read' => 'https://m.media-amazon.com/images/I/71kdiN5Y1YL._AC_UF1000,1000_QL80_.jpg',
        'the hating game' => 'https://m.media-amazon.com/images/I/717uYVw9SSL._AC_UF1000,1000_QL80_.jpg',
        'me before you' => 'https://m.media-amazon.com/images/I/81EXDfrhfQL._AC_UF1000,1000_QL80_.jpg',
        'pride and prejudice' => 'https://s3-ap-southeast-2.amazonaws.com/assets.allenandunwin.com/images/original/9780571337019.jpg',

        // Action & Adventure
        'the call of the wild' => 'https://cdn2.penguin.com.au/covers/original/9780241735282.jpg',
        'the three musketeers' => 'https://m.media-amazon.com/images/I/61l5p+L1nLL._AC_UF1000,1000_QL80_.jpg',
        "king solomon's mines" => 'https://m.media-amazon.com/images/I/91pNXFFzcaL._AC_UF1000,1000_QL80_.jpg',
        'shogun' => 'https://m.media-amazon.com/images/I/91LIU1FM-nL.jpg',
        'the lost city of z' => 'https://gpu.id/data-gpu/images/uploads/dirimg_buku/re_buku_picture_88749.jpg',
        'jurassic park' => 'https://m.media-amazon.com/images/I/91uFfTmdyYL._AC_UF1000,1000_QL80_.jpg',
        'into the wild' => 'https://m.media-amazon.com/images/I/81ojvbCjLVL._AC_UF1000,1000_QL80_.jpg',
        'life of pi' => 'https://gpu.id/data-gpu/images/img-book/94912/625186006.jpg',
        'the count of monte cristo' => 'https://gpu.id/data-gpu/images/uploads/book/2a7f3323443ea3f5d83d36685e634675.jpg',
        'treasure island' => 'https://cdn.penguin.com.au/covers/400/9780241733790.jpg',

        // Dystopian
        'station eleven' => 'https://i.ebayimg.com/images/g/BvIAAOSwhlxmee8j/s-l1200.jpg',
        'the giver' => 'https://m.media-amazon.com/images/I/81Yq5WKWfSL._AC_UF1000,1000_QL80_.jpg',
        'never let me go' => 'https://m.media-amazon.com/images/I/716qHj8vH7L._AC_UF894,1000_QL80_.jpg',
        'the maze runner' => 'https://m.media-amazon.com/images/I/71Zr3L19wYL._AC_UF1000,1000_QL80_.jpg',
        'divergent' => 'https://m.media-amazon.com/images/I/91bxBYl307L._AC_UF1000,1000_QL80_.jpg',
        "the handmaid's tale" => 'https://cdn.gramedia.com/uploads/product-metas/2mhtse2s6e.jpg',
        'brave new world' => 'https://cdn2.penguin.com.au/covers/original/9781784870140.jpg',
        'the hunger games' => 'https://m.media-amazon.com/images/I/71un2hI4mcL._AC_UF1000,1000_QL80_.jpg',
        'fahrenheit 451' => 'https://m.media-amazon.com/images/I/71C+lqPdLTL._UF1000,1000_QL80_.jpg',
        '1984' => 'https://m.media-amazon.com/images/I/61HkdyBpKOL._AC_UF894,1000_QL80_.jpg',

        // Fantasy
        'six of crows' => 'https://m.media-amazon.com/images/I/91v7vX+P9SL._AC_UF1000,1000_QL80_.jpg',
        'the way of kings' => 'https://m.media-amazon.com/images/I/81cO02Zz6VL._AC_UF1000,1000_QL80_.jpg',
        'the priory of the orange tree' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1700221964i/40275288.jpg',
        'percy jackson & the olympians: the lightning thief' => 'https://cdn.gramedia.com/uploads/product-metas/-st8-oe-e5.jpg',
        'mistborn: the final empire' => 'https://m.media-amazon.com/images/I/91U6rc7u0yL._AC_UF1000,1000_QL80_.jpg',
        'the name of the wind' => 'https://m.media-amazon.com/images/I/611iKJa7a-L._AC_UF894,1000_QL80_.jpg',
        'a game of thrones' => 'https://m.media-amazon.com/images/I/81Yd+sdYpVL._AC_UF894,1000_QL80_.jpg',
        "harry potter and the sorcerer's stone" => 'https://m.media-amazon.com/images/I/91NjWLufnNL._AC_UF1000,1000_QL80_.jpg',
        'the hobbit' => 'https://m.media-amazon.com/images/I/712cDO7d73L._AC_UF1000,1000_QL80_.jpg',
        'bumi' => 'https://gpu.id/data-gpu/images/uploads/dirimg_buku/616153002.jpg',

        // Historical Fiction
        'the pillars of the earth' => 'https://m.media-amazon.com/images/I/91iROz3B17L._UF1000,1000_QL80_.jpg',
        'bumi manusia' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1565658920i/1398034.jpg',
        'amba' => 'https://cdn.gramedia.com/uploads/product-metas/a51375-a7c.jpg',
        'gadis pantai' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1464172377i/6239158.jpg',
        'laut bercerita' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1516602134i/36393774.jpg',
        'memoirs of a geisha' => 'https://m.media-amazon.com/images/I/71tKpFP2GCL._AC_UF1000,1000_QL80_.jpg',
        'the book thief' => 'https://m.media-amazon.com/images/I/71H2SJik5AL._AC_UF894,1000_QL80_.jpg',
        'pachinko' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1766879949i/34051011.jpg',
        'all the light we cannot see' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1451015924i/22041082.jpg',
        'the nightingale' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1681839850i/21853621.jpg',

        // Horror
        'pet sematary' => 'https://d28hgpri8am2if.cloudfront.net/book_images/onix/cvr9781668075760/pet-sematary-9781668075760_lg.jpg',
        'frankenstein' => 'https://m.media-amazon.com/images/I/81z+qeG22gL._AC_UF1000,1000_QL80_.jpg',
        'sewu dino' => 'https://static.mizanstore.com/d/img/book/cover/sewu-dino.jpg',
        'janur ireng' => 'https://elibrary.bsi.ac.id/assets/images/buku/250503.jpg',
        'it' => 'https://m.media-amazon.com/images/I/71I9hVz4IKL._AC_UF1000,1000_QL80_.jpg',
        'the haunting of hill house' => 'https://m.media-amazon.com/images/I/81VKBPTy-iL._AC_UF1000,1000_QL80_.jpg',
        'mexican gothic' => 'https://m.media-amazon.com/images/I/81Q9jM2ASmL._AC_UF1000,1000_QL80_.jpg',
        'bird box' => 'https://m.media-amazon.com/images/I/81emdVIJjoL._AC_UF1000,1000_QL80_.jpg',
        'dracula' => 'https://cdn.penguin.co.uk/dam-assets/books/9780099582595/9780099582595-jacket-large.jpg',
        'the shining' => 'https://m.media-amazon.com/images/I/91U7HNa2NQL._AC_UF1000,1000_QL80_.jpg',

        // Science Fiction
        'project hail mary' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1764703833i/54493401.jpg',
        'ready player one' => 'https://m.media-amazon.com/images/I/91FGDm7MfIL.jpg',
        'the three-body problem' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1415428227i/20518872.jpg',
        'dark matter' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1472119680i/27833670.jpg',
        'the left hand of darkness' => 'https://m.media-amazon.com/images/I/71SkEbcho4L._AC_UF1000,1000_QL80_.jpg',
        'foundation' => 'https://m.media-amazon.com/images/I/91ZYBjR+gYL._AC_UF1000,1000_QL80_.jpg',
        "ender's game" => 'https://mpd-biblio-covers.imgix.net/9781429963930.jpg',
        'neuromancer' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1752514552i/6088007.jpg',
        'the martian' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1413706054i/18007564.jpg',
        'dune' => 'https://m.media-amazon.com/images/I/81DMp7F91LL._AC_UF1000,1000_QL80_.jpg',

        // Mystery
        'the girl with the dragon tattoo' => 'https://m.media-amazon.com/images/I/81YW99XIpJL._UF1000,1000_QL80_.jpg',
        'gone girl' => 'https://m.media-amazon.com/images/I/61Sx28fdUoL._AC_UF894,1000_QL80_.jpg',
        'the da vinci code' => 'https://m.media-amazon.com/images/I/615KVdtVZDL._AC_UF894,1000_QL80_.jpg',
        'murder on the orient express' => 'https://m.media-amazon.com/images/I/81aY+Fk-g8L._UF1000,1000_QL80_.jpg',
        'aroma karsa' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1519064063i/37830526.jpg',
        'gadis kretek' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1607144240i/56165893.jpg',
        'big little lies' => 'https://m.media-amazon.com/images/I/81dW7XR6gjL._AC_UF1000,1000_QL80_.jpg',
        'sharp objects' => 'https://m.media-amazon.com/images/I/91tVXBfvOdL._AC_UF894,1000_QL80_.jpg',
        'the silent patient' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1668782119i/40097951.jpg',
        'and then there were none' => 'https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1638425885i/16299.jpg',


    ];

    return $knownCovers[$titleLower] ?? '';
}