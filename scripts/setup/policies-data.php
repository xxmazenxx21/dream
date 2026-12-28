<?php
/**
 * The Policies page in both languages. Data only: policies.php writes the page
 * from it, and translations.php seeds the Arabic.
 *
 * Every text is array( English, Arabic ). The client has to approve these: do
 * not add a promise here. Once the page exists, change it in wp-admin.
 *
 * @package dream
 */

return array(
	'intro'    => array( 'These policies cover orders and quote requests made on the Dream website.', 'تنطبق هذه السياسات على الطلبات وطلبات عروض الأسعار المقدمة عبر موقع Dream.' ),

	// Keyed by the heading's anchor.
	'sections' => array(
		'orders'    => array(
			'title' => array( 'Orders and quotes', 'الطلبات وعروض الأسعار' ),
			'items' => array(
				array( 'Products that show a price can be ordered online. For other products, and for wholesale or export quantities, send us a quote request.', 'يمكن طلب المنتجات التي يظهر سعرها مباشرة من الموقع. أما باقي المنتجات وكميات الجملة والتصدير، فأرسل لنا طلب عرض سعر.' ),
				array( 'A quote request is not an order. The order starts when we agree with you on the price, the quantities and the delivery.', 'طلب عرض السعر ليس طلب شراء. يبدأ الطلب عندما نتفق معك على السعر والكميات والتوصيل.' ),
				array( 'We may contact you to confirm the details of your order.', 'قد نتواصل معك لتأكيد تفاصيل طلبك.' ),
			),
		),
		'payment'   => array(
			'title' => array( 'Prices and payment', 'الأسعار والدفع' ),
			'items' => array(
				array( 'Prices on the website are in Egyptian pounds.', 'الأسعار على الموقع بالجنيه المصري.' ),
				array( 'You see the delivery cost and the available payment methods at checkout, before you confirm your order.', 'تظهر لك تكلفة التوصيل وطرق الدفع المتاحة في صفحة إتمام الطلب، قبل تأكيد طلبك.' ),
			),
		),
		'delivery'  => array(
			'title' => array( 'Delivery', 'التوصيل' ),
			'items' => array(
				array( 'Online orders are delivered inside Egypt.', 'يتم توصيل طلبات الموقع داخل مصر.' ),
				array( 'For export orders, we agree on shipping with you in the quote.', 'في طلبات التصدير، نتفق معك على الشحن ضمن عرض السعر.' ),
			),
		),
		'returns'   => array(
			'title' => array( 'Returns and exchanges', 'الاسترجاع والاستبدال' ),
			'items' => array(
				array( 'You can return or exchange a product within 14 days of receiving it, if it is unopened, sealed and in its original condition.', 'يمكنك إرجاع المنتج أو استبداله خلال 14 يومًا من استلامه، بشرط أن يكون مغلقًا ولم يُفتح وبحالته الأصلية.' ),
				array( 'For hygiene reasons, we cannot take back or exchange a toothbrush once its pack has been opened, except in the case below.', 'لأسباب صحية، لا يمكن إرجاع أو استبدال فرشاة أسنان بعد فتح عبوتها، إلا في الحالة التالية.' ),
				array( 'If a product arrives damaged, has a manufacturing defect or is not what you ordered, tell us within 48 hours of receiving it and send photos or a video. We pay for the shipping and the exchange.', 'إذا وصلك منتج تالف أو به عيب تصنيع أو مختلف عما طلبته، أخبرنا خلال 48 ساعة من الاستلام مع صور أو فيديو يوضح المشكلة، ونتحمل نحن تكاليف الشحن والاستبدال.' ),
				array( 'We check returned products when they arrive. After we approve the return, we refund you within 7 to 14 business days, by the original payment method, bank transfer or store credit.', 'نفحص المنتجات المرتجعة عند وصولها. وبعد الموافقة على الإرجاع، نرد المبلغ خلال 7 إلى 14 يوم عمل بطريقة الدفع الأصلية أو بتحويل بنكي أو كرصيد في المتجر.' ),
				array( 'If you return a sealed product because you changed your mind, the original delivery cost and the return shipping cost are deducted from the refund.', 'إذا أرجعت منتجًا مغلقًا لأنك غيّرت رأيك، تُخصم تكلفة التوصيل الأصلية وتكلفة شحن الإرجاع من المبلغ المسترد.' ),
				array( 'To start, contact us by email or WhatsApp with your order number, the product name and the reason. We will send you a return waybill and direct you to the nearest branch of the shipping company.', 'للبدء، تواصل معنا بالبريد الإلكتروني أو الواتساب مع رقم الطلب واسم المنتج والسبب، وسنرسل لك بوليصة الإرجاع ونوجهك إلى أقرب فرع لشركة الشحن.' ),
				array( 'Nothing here reduces your rights under Egyptian consumer protection law.', 'لا ينتقص أي مما سبق من حقوقك وفقًا لقانون حماية المستهلك المصري.' ),
			),
		),
		'privacy'   => array(
			'title' => array( 'Privacy', 'الخصوصية' ),
			'items' => array(
				array( 'When you order or write to us, we collect the details you enter, such as your name, phone number, email, address and message.', 'عند تقديم طلب أو مراسلتنا، نجمع البيانات التي تدخلها، مثل الاسم ورقم الهاتف والبريد الإلكتروني والعنوان والرسالة.' ),
				array( 'We use them to answer you, prepare your order and deliver it. We do not sell them.', 'نستخدمها للرد عليك وتجهيز طلبك وتوصيله، ولا نبيعها لأي جهة.' ),
				array( 'We share only what is needed with the companies that deliver your order or process your payment.', 'لا نشارك إلا البيانات اللازمة مع الشركات التي توصل طلبك أو تعالج عملية الدفع.' ),
				array( 'The website uses the cookies it needs for the cart, your account and your language.', 'يستخدم الموقع ملفات تعريف الارتباط اللازمة لسلة التسوق وحسابك ولغتك.' ),
				array( 'You can ask us to show, correct or delete your details.', 'يمكنك أن تطلب منا الاطلاع على بياناتك أو تصحيحها أو حذفها.' ),
			),
		),
		'questions' => array(
			'title' => array( 'Questions', 'أسئلة' ),
			// The one line that is a link, to the contact page.
			'link'  => array( 'For any question, write to us from the Contact page.', 'لأي سؤال، راسلنا من صفحة التواصل.' ),
		),
	),
);
