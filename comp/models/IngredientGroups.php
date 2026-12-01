<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-12-02 09:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/IngredientGroups.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

/**
 * Which group an ingredient is listed under in a diet selector ( alliums, wheat and gluten, beans and lentils ... ). The one place that says so,
 * so the person's Diet tab and any other list of ingredients by diet group the same way. Pure: it only reads the ingredient's own row.
 */
final class IngredientGroups
{
    /** Shown in this order. "Everything else" holds whatever fits none of them. */
    public const GROUPS = ['Alliums', 'Wheat and gluten', 'Beans, lentils and pulses', 'Dairy and plant milks', 'Nuts and seeds', 'Fruit', 'Vegetables', 'Grains, bread, rice and pasta',
                           'Herbs, spices and oils', 'Sauces, stocks and sweeteners', 'Everything else'];

    public const REST = 'Everything else';

    /**
     * By name, in the order they are tried ( the first that fits wins ): a plant milk before the nut it is made from, a nut butter before dairy butter.
     * Every ingredient is listed, flagged or not: a person may avoid one for an allergy or a dislike, whatever its FODMAP.
     */
    private const NAMES = [
        ['Vegetables', '/sprouts|green beans|french beans|runner beans|snow peas|sugar snap|mangetout/i'],
        ['Herbs, spices and oils', '/(cumin|carom|fenugreek|mustard|fennel) seeds?/i'],
        ['Dairy and plant milks', '/milk|yoghurt|cream|cheese|ricotta|paneer|ghee|custard|ice cream|mascarpone|mozzarella|feta|parmesan|halloumi|creme/i'],
        ['Nuts and seeds', '/peanut|cashew|pistachio|almond|hazelnut|pecan|macadamia|brazil|walnut|pine nut|\bseeds?\b|tahini/i'],
        ['Dairy and plant milks', '/butter$/i'],
        ['Beans, lentils and pulses', '/beans?\b|lentils|chickpea|dhal|\bpeas?\b|hummus|soya mince|silken|firm tofu|tofu|tempeh|edamame|gram flour|idli|\bsev\b|papdi|falafel/i'],
        ['Herbs, spices and oils', '/black pepper|peppercorn|cayenne|paprika|\boil\b|\bsalt\b|cumin|turmeric|coriander|cardamom|cinnamon|allspice|nutmeg|cloves|mustard seeds|fenugreek|carom|asafetida|garam|masala|saffron|star anise|bay leaves?|indian bay|curry leaves|oregano|thyme|rosemary|sage|basil|mint|parsley|dill|tarragon|herbs|chilli flakes|chilli powder|dried red chillies|ginger|vanilla|bicarbonate|baking powder|fruit salts|yeast|ras el hanout|berbere|jerk|mexican seasoning|water/i'],
        ['Fruit', '/\b(apple|pear|peach|nectarine|plum|cherries|watermelon|blackberries|blueberries|strawberries|raspberries|mango|figs|dates|prunes|pomegranate|oranges|satsumas|clementines|kiwi|grapes|melon|papaya|rhubarb|cranberries|avocado|banana|pineapple|plantain|apricots?|raisins|sultanas|lemon|lime|coconut)\b/i'],
        ['Sauces, stocks and sweeteners', '/stock|sauce|paste|chutney|ketchup|vinegar|mayonnaise|jam\b|syrup|honey|marmite|gravy|pesto|pickle|piccalilli|treacle|marmalade|sugar|jaggery|chocolate|cocoa|custard powder|curry powder|ready-made|olives|capers|gherkins|mustard|tamari|soy/i'],
        ['Grains, bread, rice and pasta', '/rice|quinoa|oats|oatcakes|polenta|millet|buckwheat|cornflour|cornmeal|tapioca|tortilla|cornflakes|noodles|vermicelli|sorghum|flour|pasta|spaghetti|macaroni|penne|lasagne|bread|buns?\b|wraps?\b|baguette|bagel|crumpet|muffin|naan|pitta|flatbread/i'],
        ['Vegetables', '/./'],
    ];

    /**
     * Is there anything about this ingredient a diet cares about ( used to show the FODMAP dot and the badges, not to hide it )
     *
     * @param      array  $row  ingredient row with gluten, fodmap, allium
     */
    public static function flagged(array $row): bool
    {
        return !empty($row['gluten']) || ($row['fodmap'] ?? 'low') !== 'low' || ($row['allium'] ?? 'none') !== 'none';
    }

    /**
     * @param      array  $row  ingredient row with name, gluten, allium
     */
    public static function of(array $row): string
    {
        if (($row['allium'] ?? 'none') !== 'none') {
            return 'Alliums';
        }
        if (!empty($row['gluten'])) {
            return 'Wheat and gluten';
        }
        foreach (self::NAMES as [$group, $pattern]) {
            if (preg_match($pattern, (string) $row['name'])) {
                return $group;
            }
        }
        return self::REST;
    }
}
