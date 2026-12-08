<template>
  <div>
    <!-- 左右分栏布局（有商品列表时） -->
    <div v-show="product === null" class="layout-with-sidebar">
      <!-- 左侧分类栏 -->
      <aside class="category-sidebar">
        <div class="sidebar-header">
          <span class="sidebar-title">商品分类</span>
        </div>
        <div class="category-list">
          <div v-for="c in categories"
               :key="'category_'+c.id"
               class="category-item"
               :class="{active: selectedCategory && selectedCategory.id === c.id}"
               @click="selectCategory(c)">
            <span class="category-name">{{c.name}}</span>
            <mu-icon v-if="c.password_open" value="lock" :size="14" color="currentColor"/>
          </div>
        </div>
      </aside>

      <!-- 右侧商品展示区 -->
      <main class="product-main">
        <mu-card v-if="selectedCategory" class="my-card white-background">
          <mu-card-title class="list-select-title" :title="selectedCategory.name"></mu-card-title>

          <mu-card-text ref="product" class="product-grid">
            <!-- 密码保护提示 -->
            <div v-if="selectedCategory.password_open && !selectedCategory.products" class="password-prompt">
              <mu-icon value="lock" :size="24" color="#252321"/><br>
              <a @click="chooseCategory(selectedCategory)" class="pass-link">输入密码查看</a>
              <mu-circular-progress v-if="selectedCategory.progress" :size="40" style="margin-top: 16px;"/>
            </div>

            <!-- 空状态 -->
            <div v-else-if="selectedCategory.products && selectedCategory.products.length === 0" class="empty-state">
              暂无商品
            </div>

            <!-- 商品网格 -->
            <div v-else class="product-cards">
              <div v-for="item in selectedCategory.products"
                   :key="'product_'+selectedCategory.id+'_'+item.id"
                   class="product-card"
                   @click="chooseProduct(selectedCategory,item)">
                <!-- 商品名称 -->
                <div class="product-name">
                  {{item.name}}
                  <mu-icon v-if="item.password_open" value="lock" :size="14" color="#252321" style="margin-left: 4px;"/>
                </div>

                <!-- 标签 -->
                <div class="product-tags">
                  <mu-chip v-if="PRODUCT_MANUAL"
                           class="tag-chip"
                           :class="item.delivery === 0 ? 'tag-auto' : 'tag-manual'">
                    {{ item.delivery === 0 ? '自动发货' : '人工发货' }}
                  </mu-chip>
                  <span class="tag-stock">库存 {{item.count2}}</span>
                </div>

                <!-- 价格 -->
                <div class="product-price">
                  ¥{{item.price | moneyFilter | moneyFormatterFilter}}
                </div>
              </div>
            </div>
          </mu-card-text>
        </mu-card>
      </main>
    </div>

    <!-- 商品详情（选中商品后显示） -->
    <mu-card v-if="product !== null && product.id > 0" class="my-card white-background">
      <mu-card-text>
        <mu-circular-progress v-if="product.progress" :size="40" style="width: 100%; text-align: center"/>
        <div v-else>
          <a style="float: right; margin: -14px -14px 0 0;">
            <mu-button color="red" icon @click="$emit('update:product', null)">
              <mu-icon value="close"></mu-icon>
            </mu-button>
          </a>

          <slot name="info"/>

        </div>
      </mu-card-text>
    </mu-card>
  </div>
</template>

<script>
  import device from '~/utils/device'

  const PRODUCT_MANUAL = window.config.functions && window.config.functions.includes('product_manual');

  export default {
    name: "ProductsList",
    props: ['categories', 'category', 'product'],
    data () {
      return {
        isMobile: device.isMobile(),
        PRODUCT_MANUAL,
        selectedCategory: null
      }
    },
    mounted() {
      // 默认选中第一个分类，或当前分类
      if (this.category && this.category.id) {
        this.selectedCategory = this.category;
      } else if (this.categories && this.categories.length > 0) {
        this.selectedCategory = this.categories[0];
      }
    },
    watch: {
      category(newVal) {
        if (newVal && newVal.id) {
          this.selectedCategory = newVal;
        }
      },
      categories(newVal) {
        if (!this.selectedCategory && newVal && newVal.length > 0) {
          this.selectedCategory = newVal[0];
        }
      }
    },
    methods: {
      selectCategory(category) {
        this.selectedCategory = category;
        this.$emit('update:category', category);

        // 如果是密码保护的分类且没有商品数据，触发密码输入
        if (category.password_open && !category.products) {
          this.chooseCategory(category);
        }
      },
      chooseCategory (category) {
        this.$emit('update:category', category);
      },
      async chooseProduct (category, product) {
        this.$emit('update:category', category);
        await this.$nextTick();
        this.$emit('update:product', product);
      },
    }
  }
</script>

<style lang="scss" scoped>

  .my-card {
    padding: 16px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(37, 35, 33, 0.08);
    margin-bottom: 16px;
  }

  .list-select-title {
    .mu-card-title {
      font-size: 16px;
      font-weight: 500;
      color: #252321;
    }
  }

  /* 左右分栏布局 */
  .layout-with-sidebar {
    display: flex;
    gap: 24px;
    align-items: flex-start;
  }

  /* 左侧分类栏 */
  .category-sidebar {
    width: 240px;
    flex-shrink: 0;
    background: linear-gradient(135deg, rgba(249, 244, 232, 0.9), rgba(255, 255, 255, 0.95));
    border-radius: 12px;
    border: 1px solid rgba(37, 35, 33, 0.08);
    box-shadow: 0 2px 8px rgba(37, 35, 33, 0.08);
    position: sticky;
    top: 80px;
    max-height: calc(100vh - 100px);
    overflow: hidden;
    display: flex;
    flex-direction: column;

    .sidebar-header {
      padding: 20px 20px 16px;
      border-bottom: 1px solid rgba(37, 35, 33, 0.12);
      background: rgba(249, 244, 232, 0.5);
    }

    .sidebar-title {
      font-size: 16px;
      font-weight: 600;
      color: #252321;
    }

    .category-list {
      overflow-y: auto;
      flex: 1;
    }

    .category-item {
      padding: 14px 20px;
      cursor: pointer;
      transition: all 0.25s;
      color: #252321;
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-left: 3px solid transparent;

      .category-name {
        flex: 1;
      }

      &:hover {
        background: rgba(255, 137, 0, 0.08);
        color: #FF8900;
      }

      &.active {
        background: #FF8900;
        color: white;
        font-weight: 600;
        border-left-color: #252321;
        box-shadow: inset 0 0 0 1px rgba(0, 0, 0, 0.1);
      }
    }
  }

  /* 右侧商品主区域 */
  .product-main {
    flex: 1;
    min-width: 0;
  }

  /* 商品网格布局 */
  .product-grid {
    padding: 8px 0;

    .password-prompt, .empty-state {
      text-align: center;
      padding: 48px 20px;
      color: rgba(37, 35, 33, 0.56);
      font-size: 14px;

      .pass-link {
        color: #FF8900;
        cursor: pointer;
        text-decoration: none;
        margin-top: 8px;
        display: inline-block;

        &:hover {
          text-decoration: underline;
        }
      }
    }

    .product-cards {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
      gap: 16px;
      padding: 8px 0;

      .product-card {
        background: linear-gradient(135deg, rgba(249,244,232,0.5), rgba(255,255,255,0.9));
        border: 1px solid rgba(37, 35, 33, 0.08);
        border-radius: 12px;
        padding: 20px;
        cursor: pointer;
        transition: all 0.25s ease;
        min-height: 140px;
        position: relative;
        display: flex;
        flex-direction: column;

        &:hover {
          transform: translateY(-4px);
          box-shadow: 0 8px 24px rgba(37, 35, 33, 0.12);
          border-color: #FF8900;
        }

        .product-name {
          font-size: 17px;
          font-weight: 500;
          color: #252321;
          margin-bottom: 12px;
          line-height: 1.4;
          flex: 0 0 auto;
        }

        .product-tags {
          display: flex;
          gap: 8px;
          margin-bottom: 16px;
          flex-wrap: wrap;
          flex: 1 1 auto;
          align-items: flex-start;

          .tag-chip {
            font-size: 11px;
            height: 22px;
            line-height: 22px;
            padding: 0 10px;
            border-radius: 11px;
            font-weight: 500;
          }

          .tag-auto {
            background: #E8F5E9 !important;
            color: #2E7D32 !important;
          }

          .tag-manual {
            background: #FFF3E0 !important;
            color: #E65100 !important;
          }

          .tag-stock {
            font-size: 12px;
            color: rgba(37, 35, 33, 0.56);
            padding: 0 4px;
            line-height: 22px;
          }
        }

        .product-price {
          font-size: 26px;
          font-weight: 600;
          color: #FF8900;
          text-align: right;
          flex: 0 0 auto;
          margin-top: auto;
        }
      }
    }

    /* 响应式 */
    @media (max-width: 1024px) {
      .product-cards {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 768px) {
      .product-cards {
        grid-template-columns: 1fr;
      }
    }
  }

  /* 移动端响应式 */
  @media (max-width: 768px) {
    .layout-with-sidebar {
      flex-direction: column;
      gap: 16px;
    }

    .category-sidebar {
      width: 100%;
      position: static;
      max-height: none;

      .sidebar-header {
        display: none;
      }

      .category-list {
        display: flex;
        overflow-x: auto;
        overflow-y: visible;
        white-space: nowrap;
        padding: 8px 12px;
        gap: 8px;
      }

      .category-item {
        padding: 8px 16px;
        border-radius: 20px;
        border: 1px solid rgba(37, 35, 33, 0.12);
        border-left-width: 1px !important;
        flex-shrink: 0;

        &.active {
          background: #FF8900;
          color: white;
          border-color: #FF8900;
        }
      }
    }
  }
</style>

<style lang="scss">
  .s-opacity-75 {
    .product-grid {
      .product-card {
        background: linear-gradient(135deg, rgba(249,244,232,0.4), rgba(255,255,255,0.8));
      }
    }
  }
</style>
