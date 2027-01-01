# Profondeur des photos (Depth Anything V2 Small, Apache 2.0) : 0 = loin, 1 = près
import torch, cv2, numpy as np
from transformers import AutoImageProcessor, AutoModelForDepthEstimation
torch.set_num_threads(2); P = AutoImageProcessor.from_pretrained('/root/v/dep'); M = AutoModelForDepthEstimation.from_pretrained('/root/v/dep').eval()
for n in ('thieb', 'yassa', 'bissap', 'cover'):
    a = cv2.imread(f'/root/v/hi/{n}.png'); s = 700/min(a.shape[:2]); b = cv2.resize(a, None, fx=s, fy=s, interpolation=cv2.INTER_AREA)
    with torch.no_grad(): d = M(**P(images=b[..., ::-1].copy(), return_tensors='pt', size={'height': 700, 'width': int(700*a.shape[1]/a.shape[0])//14*14})).predicted_depth[0].numpy()
    d = (d-d.min())/(d.max()-d.min()); d = cv2.resize(d.astype(np.float32), (b.shape[1], b.shape[0]), interpolation=cv2.INTER_CUBIC)
    d = cv2.dilate(d, np.ones((5, 5))); d = cv2.GaussianBlur(d, (0, 0), 2.5); np.save(f'/root/v/hi/{n}_d.npy', d.astype(np.float32)); cv2.imwrite(f'/root/v/hi/{n}_d.jpg', d*255); print(n, a.shape, d.mean())
