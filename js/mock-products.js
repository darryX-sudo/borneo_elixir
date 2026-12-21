
const MOCK_PRODUCTS = [
  {
    id: 1,
    name: "Borneo Oud Extrait",
    category: "Artisanal Fragrances",
    partner: "LAB13 Extrait de Parfum",
    description: "A deep, resinous extrait de parfum inspired by Bornean agarwood and rainforest botanicals.",
    price: 320.00,
    stock: 8,
    image: "images/oud.jpeg"
  },
  {
    id: 2,
    name: "Rafflesia Bloom Eau de Parfum",
    category: "Artisanal Fragrances",
    partner: "LAB13 Extrait de Parfum",
    description: "A floral-woody tribute to the Rafflesia, Sarawak's iconic bloom.",
    price: 285.00,
    stock: 12,
    image: "images/rafflesia.jpeg"
  },
  {
    id: 3,
    name: "Pepper Vine Extrait",
    category: "Artisanal Fragrances",
    partner: "LAB13 Extrait de Parfum",
    description: "Spicy Sarawak black pepper layered over warm amber.",
    price: 295.00,
    stock: 5,
    image: "images/pepper.jpeg"
  },
  {
    id: 4,
    name: "Rainforest Vetiver",
    category: "Artisanal Fragrances",
    partner: "LAB13 Extrait de Parfum",
    description: "Earthy vetiver with a green Bornean canopy accord.",
    price: 270.00,
    stock: 0,
    image: "images/vetiver.jpeg"
  },
  {
    id: 5,
    name: "Kek Lapis Sarawak Classic",
    category: "Traditional Food and Delicacies",
    partner: "Kek Lapis Warisan Sdn Bhd",
    description: "Handcrafted layered cake baked with premium butter and time-honoured recipes.",
    price: 45.00,
    stock: 20,
    image: "images/keklapis.jpeg"
  },
  {
    id: 6,
    name: "Kek Lapis Pandan",
    category: "Traditional Food and Delicacies",
    partner: "Kek Lapis Warisan Sdn Bhd",
    description: "Fragrant pandan layered cake, moist and richly spiced.",
    price: 48.00,
    stock: 15,
    image: "images/keklapis-pandan.jpeg"
  },
  {
    id: 7,
    name: "Kek Lapis Cheese",
    category: "Traditional Food and Delicacies",
    partner: "Kek Lapis Warisan Sdn Bhd",
    description: "Creamy cheese-infused layered cake for modern palates.",
    price: 52.00,
    stock: 10,
    image: "images/keklapis-cheese.jpg"
  },
  {
    id: 8,
    name: "Kek Lapis Prune",
    category: "Traditional Food and Delicacies",
    partner: "Kek Lapis Warisan Sdn Bhd",
    description: "Sweet prune layered cake, a festive favourite.",
    price: 50.00,
    stock: 3,
    image: "images/keklapis-prune.jpeg"
  },
  {
    id: 9,
    name: "Tuak Atelier Reserve",
    category: "Traditional Beverages",
    partner: "Tuak Atelier",
    description: "Small-batch rice wine blending Dayak fermentation heritage with local botanicals.",
    price: 85.00,
    stock: 6,
    image: "images/tuak-reserve.jpeg"
  },
  {
    id: 10,
    name: "Tuak Botanica",
    category: "Traditional Beverages",
    partner: "Tuak Atelier",
    description: "Rice wine infused with Bornean ginger and lemongrass.",
    price: 78.00,
    stock: 9,
    image: "images/tuak-botanica.jpeg"
  },
  {
    id: 11,
    name: "Tuak Heritage Blend",
    category: "Traditional Beverages",
    partner: "Tuak Atelier",
    description: "Traditional Dayak rice wine, unfiltered and full-bodied.",
    price: 65.00,
    stock: 12,
    image: "images/tuak-heritage.jpeg"
  },
  {
    id: 12,
    name: "Tuak Gift Set",
    category: "Traditional Beverages",
    partner: "Tuak Atelier",
    description: "Three-bottle gift set of artisanal Tuak.",
    price: 220.00,
    stock: 4,
    image: "images/tuak-set.jpeg"
  },
  {
    id: 13,
    name: "Baju Melanau Traditional",
    category: "Cultural Apparel",
    partner: "Butik Busana Melanau",
    description: "Traditional Melanau attire tailored for cultural festivities.",
    price: 250.00,
    stock: 4,
    image: "images/baju-melanau.jpeg"
  },
  {
    id: 14,
    name: "Melanau Wedding Ensemble",
    category: "Cultural Apparel",
    partner: "Butik Busana Melanau",
    description: "Bespoke heritage wedding ensemble with intricate detailing.",
    price: 680.00,
    stock: 2,
    image: "images/baju-wedding.jpeg"
  },
  {
    id: 15,
    name: "Melanau Formal Set",
    category: "Cultural Apparel",
    partner: "Butik Busana Melanau",
    description: "Refined formal heritage wear for ceremonies.",
    price: 320.00,
    stock: 6,
    image: "images/baju-formal.jpeg"
  },
  {
    id: 16,
    name: "Melanau Accessory Set",
    category: "Cultural Apparel",
    partner: "Butik Busana Melanau",
    description: "Handcrafted accessories to complete traditional attire.",
    price: 95.00,
    stock: 8,
    image: "images/baju-acc.jpeg"
  },
  {
    id: 17,
    name: "Pua Kumbu Table Runner",
    category: "Handicrafts and Accessories",
    partner: "Tanoti Crafts",
    description: "Handwoven heritage textile table runner, one of a kind.",
    price: 189.90,
    stock: 10,
    image: "images/puakumbu-runner.jpeg"
  },
  {
    id: 18,
    name: "Songket Cushion Cover",
    category: "Handicrafts and Accessories",
    partner: "Tanoti Crafts",
    description: "Handwoven Songket cushion cover with metallic thread.",
    price: 120.00,
    stock: 14,
    image: "images/songket.jpeg"
  },
  {
    id: 19,
    name: "Penan Rattan Basket",
    category: "Handicrafts and Accessories",
    partner: "Tanoti Crafts",
    description: "Handwoven Penan rattan basket, ethically sourced.",
    price: 75.50,
    stock: 3,
    image: "images/rattan-basket.jpg"
  },
  {
    id: 20,
    name: "Pua Kumbu Wall Hanging",
    category: "Handicrafts and Accessories",
    partner: "Tanoti Crafts",
    description: "Ceremonial Pua Kumbu wall hanging, artisan-made.",
    price: 420.00,
    stock: 2,
    image: "images/puakumbu-wall.jpeg"
  }
];
