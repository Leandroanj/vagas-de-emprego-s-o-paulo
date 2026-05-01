<?php get_header(); ?>
<main class="container">
  <h1>Vagas em destaque</h1>
  <div class="job-grid">
    <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
      <article class="job-card">
        <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
        <p><?php echo esc_html(get_post_meta(get_the_ID(), '_tvbr_company', true)); ?> - <?php echo esc_html(get_post_meta(get_the_ID(), '_tvbr_location', true)); ?></p>
        <p><?php echo esc_html(wp_trim_words(get_the_content(), 20)); ?></p>
      </article>
    <?php endwhile; else: ?>
      <p>Nenhuma vaga publicada ainda.</p>
    <?php endif; ?>
  </div>
</main>
<?php get_footer(); ?>
