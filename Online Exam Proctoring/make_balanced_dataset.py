import os, random, shutil

SRC = r"OEP_database\OEP_cls_dataset"
OUT = r"OEP_database\OEP_cls_dataset_balanced"

SPLITS = ["train", "val", "test"]
CLASSES = ["cheating", "normal"]
SEED = 42
img_ext = (".jpg", ".jpeg", ".png", ".bmp", ".webp")

random.seed(SEED)

def list_imgs(path):
    return [f for f in os.listdir(path) if f.lower().endswith(img_ext)]

# create folders
for sp in SPLITS:
    for c in CLASSES:
        os.makedirs(os.path.join(OUT, sp, c), exist_ok=True)

for sp in SPLITS:
    cheat_dir = os.path.join(SRC, sp, "cheating")
    norm_dir  = os.path.join(SRC, sp, "normal")

    cheat = list_imgs(cheat_dir)
    norm  = list_imgs(norm_dir)

    k = min(len(cheat), len(norm))
    norm_sample = random.sample(norm, k)

    # copy all cheating (k will equal cheating count usually)
    for f in cheat:
        shutil.copy2(os.path.join(cheat_dir, f), os.path.join(OUT, sp, "cheating", f))

    # copy sampled normal
    for f in norm_sample:
        shutil.copy2(os.path.join(norm_dir, f), os.path.join(OUT, sp, "normal", f))

    print(sp, "cheating:", len(cheat), "normal_used:", len(norm_sample))

print("✅ Balanced dataset saved to:", OUT)
