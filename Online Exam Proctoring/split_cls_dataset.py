import os, random, shutil

SRC = r"OEP_database\OEP_frames"     
OUT = r"OEP_database\OEP_cls_dataset"
SPLITS = {"train": 0.8, "val": 0.1, "test": 0.1}
CLASSES = ["cheating", "normal"]
SEED = 42

img_ext = (".jpg", ".jpeg", ".png", ".bmp", ".webp")

random.seed(SEED)

# create folders
for s in SPLITS:
    for c in CLASSES:
        os.makedirs(os.path.join(OUT, s, c), exist_ok=True)

# split and copy
for c in CLASSES:
    src_class_dir = os.path.join(SRC, c)
    files = [f for f in os.listdir(src_class_dir) if f.lower().endswith(img_ext)]
    random.shuffle(files)

    n = len(files)
    if n == 0:
        raise RuntimeError(f"No images found in {src_class_dir}")

    n_train = int(n * SPLITS["train"])
    n_val = int(n * SPLITS["val"])

    split_files = {
        "train": files[:n_train],
        "val": files[n_train:n_train + n_val],
        "test": files[n_train + n_val:]
    }

    for split, flist in split_files.items():
        for f in flist:
            src = os.path.join(src_class_dir, f)
            dst = os.path.join(OUT, split, c, f)
            shutil.copy2(src, dst)

    print(c, {k: len(v) for k, v in split_files.items()})

print("✅ Done. Dataset saved to:", OUT)
