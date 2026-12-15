
## Product Requirements Document (PRD)

**Project Name:** Batch-Based POS & Inventory Management Module

**Document Version:** 1.0

---

### 1. Project Overview & Objective (စီမံကိန်း အကျဉ်းချုပ်နှင့် ရည်ရွယ်ချက်)

လက်ရှိတွင် Google Sheets ဖြင့် မှတ်သားနေရသဖြင့် ထုတ်လုပ်ရက်စွဲ (Manufacturing Date) နှင့် သက်တမ်းကုန်ဆုံးရက် (Expire Date) အလိုက် လက်ကျန်စာရင်းများကို ခြေရာခံရန် အခက်အခဲရှိနေသော လုပ်ငန်းအတွက် **Standalone POS Inventory Module** တစ်ခု တည်ဆောက်ရန် ဖြစ်သည်။

* **အဓိက ရည်မှန်းချက်:** စာရင်းကိုင်ပညာရပ်ဆိုင်ရာ ရှုပ်ထွေးမှုများ (Double-entry Accounting / General Ledger) လုံးဝမပါဝင်ဘဲ၊ ပစ္စည်းအဝင်/အထွက် (In/Out) နှင့် Batch အလိုက် လက်ကျန်အရေအတွက်ကို လွယ်ကူတိကျစွာ ထိန်းချုပ်နိုင်ရန် ဖြစ်သည်။
* **ပစ်မှတ်ထားသော အသုံးပြုသူ (Target User):** စာရင်းကိုင်ဝန်ထမ်း သီးသန့်မခန့်ထားဘဲ လုပ်ငန်းရှင် (Engineering Background ရှိသူ) ကိုယ်တိုင် နေ့စဉ် အရောင်းနှင့် စတော့ခ်စာရင်းများကို တိုက်ရိုက်ဖြည့်သွင်း အသုံးပြုမည်ဖြစ်သည်။

---

### 2. System Scope & Constraints (စနစ်နယ်ပယ်နှင့် ကန့်သတ်ချက်များ)

| အပိုင်း | ပါဝင်ရမည့် အချက် (In-Scope) | မပါဝင်ရမည့် အချက် (Out-of-Scope) |
| --- | --- | --- |
| **Inventory** | Batch အလိုက် Stock In / Out မှတ်သားခြင်း၊ Balance တွက်ချက်ခြင်း | Auto-FIFO ဖြင့် အလိုအလျောက် ဖြတ်တောက်ခြင်း |
| **POS / Sales** | အရောင်းစာရင်းသွင်းချိန်တွင် Batch ရွေးချယ်ပြီး Stock နုတ်ယူခြင်း | ငွေစာရင်းရှင်းတမ်း၊ အရှုံးအမြတ်စာရင်း (P&L)၊ Ledger များ |
| **Reporting** | Date အမျိုးအစားအလိုက် Stock Report ကြည့်ရှုခြင်းနှင့် Excel Export ထုတ်ခြင်း | အခွန်စာရင်းနှင့် အခြား Accounting Report များ |
| **Integration** | သီးသန့် Standalone စနစ်အဖြစ် အလုပ်လုပ်ခြင်း | အခြား Accounting Software များနှင့် ချိတ်ဆက်ခြင်း (ဥပမာ - odoo) |

---

### 3. Core Functional Requirements (အဓိက လုပ်ဆောင်ချက်များ)

#### 3.1 Product & Batch Master (ပစ္စည်းနှင့် Batch စာရင်းသွင်းခြင်း)

* ပစ္စည်းတစ်ခုချင်းစီအတွက် အောက်ပါ အချက်အလက်များကို သိမ်းဆည်းနိုင်ရမည်-
* `Inventory Code` (ပစ္စည်းကုဒ်)
* `Product Name` (ပစ္စည်းအမည်)
* `Unit` (ရေတွက်ပုံ ယူနစ် - ဥပမာ- ဗူး)


* စတော့ခ်အသစ် ဝင်ရောက်တိုင်း (Stock In) သီးခြား Batch တစ်ခုအနေဖြင့် မှတ်သားနိုင်ရမည်-
* `Manufacturing Date` (ထုတ်လုပ်သည့်ရက်စွဲ - ဥပမာ- 2026-10-01)
* `Expire Date` (သက်တမ်းကုန်ဆုံးမည့်ရက်စွဲ)
* `In Quantity` (အဝင် အရေအတွက်)



#### 3.2 Manual Batch Selection Logic (စိတ်ကြိုက် Batch ရွေးချယ်ထုတ်ယူခြင်း)

* ပုံမှန်စနစ်များကဲ့သို့ FIFO (First-In, First-Out) စနစ်ဖြင့် အစောဆုံးရက်စွဲမှ အလိုအလျောက် နုတ်ယူခြင်း **မပြုလုပ်ရပါ**။
* အရောင်းပြုလုပ်ချိန် သို့မဟုတ် ပစ္စည်းထုတ်ယူချိန်တွင် သက်ဆိုင်ရာ `Inventory Code` အောက်၌ လက်ကျန်ရှိနေသော Batch စာရင်းများ (Manufacturing Date နှင့် Expire Date အလိုက် ကျန်ရှိအရေအတွက်) ကို ပြသပေးရမည်။
* အသုံးပြုသူသည် Customer ၏ လိုအပ်ချက်အပေါ်မူတည်၍ မိမိထုတ်ပေးလိုသည့် Batch ကို ကိုယ်တိုင်ရွေးချယ် (Manual Select) ပြီး အရေအတွက် ထည့်သွင်းနုတ်ယူနိုင်ရမည်။

> **Business Logic ဥပမာ-**
> * အောက်တိုဘာလထုတ် လက်ကျန် = ၁၀ ဗူး၊ နိုဝင်ဘာလထုတ် လက်ကျန် = ၁၀ ဗူး၊ ဒီဇင်ဘာလထုတ် လက်ကျန် = ၁၀ ဗူး ရှိသည်ဆိုပါစို့။
> * Customer (က) အား ဒီဇင်ဘာလထုတ် ၅ ဗူး ရွေးချယ်ရောင်းချလိုက်ပါက ဒီဇင်ဘာလထုတ် လက်ကျန်သည် ၅ ဗူးသာ ကျန်ရှိရမည်ဖြစ်ပြီး၊ အောက်တိုဘာနှင့် နိုဝင်ဘာလထုတ် လက်ကျန်များသည် ၁၀ ဗူးစီ အတိုင်း မပြောင်းလဲဘဲ ရှိနေရမည်။
> 
> 

#### 3.3 Simplified POS Interface (အရောင်းစာရင်းသွင်းခြင်း)

* အရောင်းကောင်တာ (POS) မျက်နှာပြင်သည် ရှုပ်ထွေးမှုမရှိဘဲ မြန်ဆန်စွာ စာရင်းသွင်းနိုင်ရမည်။
* ပစ္စည်းရွေးချယ်ခြင်း $\rightarrow$ သက်ဆိုင်ရာ Batch (MFG/EXP Date) ရွေးချယ်ခြင်း $\rightarrow$ အရေအတွက် ထည့်သွင်းခြင်း $\rightarrow$ အတည်ပြုခြင်း (Confirm Sale) ဟူသော အဆင့်များဖြင့် စတော့ခ်လက်ကျန်ကို တိုက်ရိုက်နုတ်ယူပေးရမည်။

#### 3.4 Inventory Balance & Reporting (လက်ကျန်စာရင်းနှင့် အစီရင်ခံစာ)

* **Stock Balance View:** ပစ္စည်းတစ်မျိုးချင်းစီ၏ စုစုပေါင်းလက်ကျန် (Total Balance) အပြင် Batch တစ်ခုချင်းစီအလိုက် လက်ကျန် (In / Out / Balance) ကို အသေးစိတ် ကြည့်ရှုနိုင်ရမည်။
* **Date-based Filtering:** Manufacturing Date နှင့် Expire Date အမျိုးအစားများအလိုက် စစ်ထုတ် (Filter) ကြည့်ရှုနိုင်ရမည်။ (ဥပမာ - သက်တမ်းကုန်ရန် နီးကပ်နေသော ပစ္စည်းများကို အလွယ်တကူ ရှာဖွေနိုင်ရန်)
* **Excel Export:** စနစ်အတွင်းရှိ Inventory Report များနှင့် Stock Movement စာရင်းများကို `.xlsx` သို့မဟုတ် `.csv` (Excel Format) ဖြင့် တစ်ချက်နှိပ်ရုံဖြင့် Export ထုတ်ယူနိုင်ရမည်။

---

### 4. Non-Functional Requirements (စနစ်ပိုင်းဆိုင်ရာ အရည်အသွေး သတ်မှတ်ချက်များ)

* **Usability (အသုံးပြုရ လွယ်ကူမှု):** ယခင်က Google Sheets သုံးစွဲခဲ့သူဖြစ်သဖြင့် Excel/Sheet ပုံစံကဲ့သို့ ရှင်းလင်းမြင်သာသော Table View များဖြင့် တည်ဆောက်ပေးရမည်။
* **Data Integrity (ဒေတာ တိကျမှု):** Excel တွင် Formula မှားယွင်းခြင်း၊ ဖျက်မိခြင်းကဲ့သို့ ပြဿနာများ မဖြစ်ပေါ်စေရန် Database ဖြင့် စနစ်တကျ ထိန်းသိမ်းထားရမည်ဖြစ်ပြီး လက်ကျန်ထက် ပိုမိုထုတ်ယူခြင်း (Negative Stock) ကို စနစ်က တားမြစ်ပေးရမည်။
* **Platform:** Web-based Application (သို့မဟုတ်) Desktop တွင် ပေါ့ပေါ့ပါးပါး အသုံးပြုနိုင်သော စနစ်ဖြစ်ရမည်။

---

### 5. Proposed Database Schema (အကြမ်းဖျင်း ဒေတာဘေ့စ် ဖွဲ့စည်းပုံ)

Developer များ အလွယ်တကူ စတင်နိုင်ရန် အခြေခံ Table ဖွဲ့စည်းပုံကို အောက်ပါအတိုင်း အကြံပြုထားပါသည်-

1. **`products` Table**
* `id` (Primary Key)
* `inventory_code` (Unique String)
* `name` (String)
* `unit` (String - e.g., Can, Bottle, Box)


2. **`product_batches` Table**
* `id` (Primary Key)
* `product_id` (Foreign Key $\rightarrow$ `products.id`)
* `batch_no` (Optional String)
* `mfg_date` (Date)
* `exp_date` (Date)
* `initial_qty` (Integer/Decimal)
* `current_balance` (Integer/Decimal)


3. **`stock_transactions` Table (In / Out Log)**
* `id` (Primary Key)
* `batch_id` (Foreign Key $\rightarrow$ `product_batches.id`)
* `transaction_type` (Enum: `IN`, `OUT_POS`, `ADJUSTMENT`)
* `quantity` (Integer/Decimal)
* `transaction_date` (DateTime)
* `remarks` (Text - Optional)



---

