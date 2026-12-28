<?php
/**
 * The products, their attributes and the category descriptions, in both
 * languages. Data only: products.php, categories.php, media.php and
 * translations.php each read what they need from here, so a text and its Arabic
 * are never kept in two places.
 *
 * Every text is array( English, Arabic ). The claims come from each product's
 * own packaging: do not add any or move them between products. A 'bristles' or
 * 'contents' key that is missing means the client has not confirmed it.
 * "Qween" and "Cruse" are the brand's own spellings.
 *
 * @package dream
 */

$dream_curved_adult = array(
	array( 'Curved bristles that follow the angle of your teeth and molars', 'شعيرات منحنية بنفس ميل الأسنان والضروس' ),
	array( 'A streamlined, flexible handle for better control and balanced pressure', 'مقبض انسيابي ومرن لتحكم أفضل وضغط متوازن' ),
	array( 'End-rounded bristles that brush without scratching enamel', 'شعيرات بأطراف دائرية تنظف دون خدش المينا' ),
	array( 'Fine nylon bristles that feel smooth in use', 'شعيرات نايلون دقيقة وناعمة عند الاستخدام' ),
);

$dream_small_head = array(
	array( 'A small head that is easy to move around the mouth', 'رأس صغير يسهل تحريكه داخل الفم' ),
	array( 'An attractive handle that encourages children to brush', 'مقبض جذاب يشجع الطفل على تنظيف أسنانه' ),
	array( 'A streamlined, flexible handle for better control and balanced pressure', 'مقبض انسيابي ومرن لتحكم أفضل وضغط متوازن' ),
	array( 'End-rounded bristles that brush without scratching enamel', 'شعيرات بأطراف دائرية تنظف دون خدش المينا' ),
);

$dream_everyday = array(
	array( 'Fresh breath', 'نفس منعش' ),
	array( 'Cleans deep', 'تنظيف عميق' ),
	array( 'Healthier gums', 'لثة أكثر صحة' ),
);

$dream_curved_short = array( 'Adult toothbrush with curved bristles and a comfortable handle.', 'فرشاة أسنان للكبار بشعيرات منحنية ومقبض مريح.' );

return array(
	'categories' => array(
		'adults' => array( 'Soft, medium and hard toothbrushes for adults.', 'فرش أسنان للكبار بشعيرات ناعمة ومتوسطة وصلبة.' ),
		'kids'   => array( 'Soft toothbrushes with handles that make children want to brush.', 'فرش أسنان ناعمة للأطفال بمقابض تشجعهم على تنظيف أسنانهم.' ),
	),

	// In the order they are shown. Terms are keyed by slug.
	'attributes' => array(
		'bristles' => array(
			'label' => array( 'Bristles', 'الشعيرات' ),
			'terms' => array(
				'soft'   => array( 'Soft', 'ناعمة' ),
				'medium' => array( 'Medium', 'متوسطة' ),
				'hard'   => array( 'Hard', 'صلبة' ),
			),
		),
		'contents' => array(
			'label' => array( 'Contents', 'المحتوى' ),
			'terms' => array(
				'box-of-12' => array( 'Box of 12', 'علبة 12 فرشاة' ),
			),
		),
		'made-in'  => array(
			'label' => array( 'Made in', 'بلد الصنع' ),
			'terms' => array(
				'egypt' => array( 'Egypt', 'مصر' ),
			),
		),
	),

	/*
	 * Keyed by slug, which is also the photo's file name, and in shop order. More
	 * than one kind of bristles makes a variable product.
	 */
	'products'   => array(
		'cruse'              => array(
			'name'     => 'Cruse',
			'category' => 'adults',
			'featured' => true,
			'bristles' => array( 'soft', 'medium', 'hard' ),
			'short'    => array( 'Adult toothbrush in soft, medium or hard bristles.', 'فرشاة أسنان للكبار بشعيرات ناعمة أو متوسطة أو صلبة.' ),
			'points'   => $dream_everyday,
		),
		'colors'             => array(
			'name'     => 'Colors',
			'category' => 'adults',
			'bristles' => array( 'soft', 'medium', 'hard' ),
			'short'    => array( 'Bright two-tone adult toothbrush in soft, medium or hard bristles.', 'فرشاة أسنان للكبار بألوان زاهية، بشعيرات ناعمة أو متوسطة أو صلبة.' ),
			'points'   => $dream_everyday,
		),
		'black-and-white'    => array(
			'name'     => 'Black & White',
			'category' => 'adults',
			'featured' => true,
			'bristles' => array( 'soft' ),
			'short'    => array( 'Soft adult toothbrush with black and white bristles.', 'فرشاة أسنان ناعمة للكبار بشعيرات سوداء وبيضاء.' ),
			'points'   => $dream_everyday,
		),
		'crystal'            => array(
			'name'     => 'Crystal',
			'category' => 'adults',
			'featured' => true,
			'contents' => array( 'box-of-12' ),
			'short'    => $dream_curved_short,
			'points'   => $dream_curved_adult,
		),
		'star'               => array(
			'name'     => 'Star',
			'category' => 'adults',
			'contents' => array( 'box-of-12' ),
			'short'    => $dream_curved_short,
			'points'   => $dream_curved_adult,
		),
		'qween'              => array(
			'name'     => 'Qween',
			'category' => 'adults',
			'contents' => array( 'box-of-12' ),
			'short'    => $dream_curved_short,
			'points'   => $dream_curved_adult,
		),
		'ninja'              => array(
			'name'     => 'Ninja',
			'category' => 'kids',
			'featured' => true,
			'bristles' => array( 'soft' ),
			'short'    => array( "Soft kids' toothbrush with a smiling handle.", 'فرشاة أسنان ناعمة للأطفال بمقبض مبتسم.' ),
		),
		'winny-with-toy-car' => array(
			'name'     => 'Winny with Toy Car',
			'category' => 'kids',
			'bristles' => array( 'soft' ),
			'contents' => array( 'box-of-12' ),
			'short'    => array( "Soft kids' toothbrush that comes with a toy car.", 'فرشاة أسنان ناعمة للأطفال ومعها سيارة لعبة.' ),
			'points'   => $dream_small_head,
		),
		'winny-with-goggles' => array(
			'name'     => 'Winny with Goggles',
			'category' => 'kids',
			'bristles' => array( 'soft' ),
			'contents' => array( 'box-of-12' ),
			'short'    => array( "Soft kids' toothbrush that comes with goggles.", 'فرشاة أسنان ناعمة للأطفال ومعها نظارة.' ),
			'points'   => $dream_small_head,
		),

		// Drafts: the client still has to confirm these two.
		'qween-kids'         => array(
			'name'     => 'Qween Kids',
			'category' => 'kids',
			'draft'    => true,
			'bristles' => array( 'soft' ),
			'contents' => array( 'box-of-12' ),
			'short'    => array( "Soft kids' toothbrush with a small head.", 'فرشاة أسنان ناعمة للأطفال برأس صغير.' ),
			'points'   => $dream_small_head,
		),
		'ninja-with-beads'   => array(
			'name'     => 'Ninja with Beads',
			'category' => 'kids',
			'draft'    => true,
			'bristles' => array( 'soft' ),
			'short'    => array( "Soft kids' toothbrush with colourful beads in the case.", 'فرشاة أسنان ناعمة للأطفال مع حبات ملونة داخل العبوة.' ),
		),
	),
);
